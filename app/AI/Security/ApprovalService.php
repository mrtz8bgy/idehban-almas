<?php

namespace App\AI\Security;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolExecutor;
use App\AI\Tools\ToolRegistry;
use App\AI\Tools\ToolResult;
use App\Models\Ai\AiApprovalRequest;
use App\Models\User;
use App\Notifications\AiNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * گردش‌کار تأیید عملیات حساس:
 *   پیشنهاد (ابزار) ← نمایش جزئیات در پنل ← تأیید صریح مدیر ← اجرای «دقیقاً یک‌بار».
 * اجرای یک‌باره با قفل اتمیک + تغییر وضعیت شرطی (pending → executing) تضمین می‌شود.
 */
class ApprovalService
{
    public const TTL_HOURS = 24;

    public function propose(ToolDefinition $tool, array $args, ToolContext $ctx): AiApprovalRequest
    {
        $hash = hash('sha256', $tool->name.'|'.json_encode($args, JSON_UNESCAPED_UNICODE).'|'.$ctx->user->id);

        // جلوگیری از درخواست تکراری یکسان در حالت انتظار
        $existing = AiApprovalRequest::query()
            ->where('arguments_hash', $hash)->where('status', 'pending')->where('expires_at', '>', now())
            ->first();
        if ($existing) {
            return $existing;
        }

        $approval = AiApprovalRequest::create([
            'code'           => 'APR-'.strtoupper(Str::random(8)),
            'tool_name'      => $tool->name,
            'arguments'      => $args,
            'arguments_hash' => $hash,
            'summary'        => $tool->summarize($args, $ctx),
            'requested_by'   => $ctx->user->id,
            'connection_id'  => $ctx->connection?->id,
            'channel'        => $ctx->channel,
            'status'         => 'pending',
            'expires_at'     => now()->addHours(self::TTL_HOURS),
        ]);

        audit('ai.approval.requested', 'ai', $approval, [], [
            'code' => $approval->code, 'tool' => $tool->name, 'summary' => $approval->summary, 'channel' => $ctx->channel,
        ]);

        $this->notifyApprovers($approval);

        return $approval;
    }

    /** تأیید و اجرا — فقط کاربر دارای ai.approval.approve و مجوز خود ابزار */
    public function approve(AiApprovalRequest $approval, User $approver, ?string $note = null): ToolResult
    {
        $lock = Cache::lock('ai-approval-'.$approval->id, 30);
        if (! $lock->get()) {
            throw new RuntimeException('این درخواست هم‌اکنون در حال پردازش است.');
        }

        try {
            // تغییر وضعیت شرطی — اگر هم‌زمان کس دیگری تأیید کرده باشد، صفر ردیف تغییر می‌کند
            $claimed = AiApprovalRequest::query()
                ->whereKey($approval->id)->where('status', 'pending')->where('expires_at', '>', now())
                ->update(['status' => 'executing', 'decided_by' => $approver->id, 'decided_at' => now(), 'decision_note' => $note]);
            if ($claimed !== 1) {
                throw new RuntimeException('این درخواست دیگر در وضعیت انتظار نیست یا منقضی شده است.');
            }
            $approval->refresh();

            $tool = app(ToolRegistry::class)->find($approval->tool_name);
            $ctx = new ToolContext($approver, ToolContext::CHANNEL_APPROVAL, 'APR-'.$approval->id.'-'.Str::upper(Str::random(4)), $approval->connection, $approval, request()->ip());

            $result = $tool
                ? app(ToolExecutor::class)->execute($approval->tool_name, $approval->arguments ?? [], $ctx)
                : new ToolResult('not_found', [], 'ابزار دیگر وجود ندارد.', 'unknown_tool');

            DB::table('ai_approval_requests')->where('id', $approval->id)->update([
                'status'        => $result->status === 'success' ? 'executed' : 'failed',
                'executed_at'   => now(),
                'result'        => json_encode(Redactor::redact($result->toArray()), JSON_UNESCAPED_UNICODE),
                'error_message' => $result->isError() ? mb_substr((string) $result->message, 0, 500) : null,
                'updated_at'    => now(),
            ]);

            audit('ai.approval.approved', 'ai', $approval, ['status' => 'pending'], [
                'status' => $result->status === 'success' ? 'executed' : 'failed', 'tool' => $approval->tool_name, 'note' => $note,
            ]);

            return $result;
        } finally {
            $lock->release();
        }
    }

    public function reject(AiApprovalRequest $approval, User $approver, ?string $note = null): void
    {
        $updated = AiApprovalRequest::query()->whereKey($approval->id)->where('status', 'pending')
            ->update(['status' => 'rejected', 'decided_by' => $approver->id, 'decided_at' => now(), 'decision_note' => $note]);
        if ($updated !== 1) {
            throw new RuntimeException('این درخواست دیگر در وضعیت انتظار نیست.');
        }
        audit('ai.approval.rejected', 'ai', $approval, ['status' => 'pending'], ['status' => 'rejected', 'note' => $note]);
    }

    public function expireStale(): int
    {
        return AiApprovalRequest::query()->where('status', 'pending')->where('expires_at', '<=', now())->update(['status' => 'expired']);
    }

    protected function notifyApprovers(AiApprovalRequest $approval): void
    {
        $approvers = User::query()->where('status', 'active')->get()
            ->filter(fn (User $u) => $u->can('ai.approval.approve') && $u->id !== null);

        foreach ($approvers as $user) {
            $user->notify(new AiNotification(
                'درخواست تأیید عملیات هوش مصنوعی',
                $approval->code.' — '.Str::limit($approval->summary, 140),
                route('admin.ai.approvals.show', $approval),
                'warning',
            ));
        }
    }
}
