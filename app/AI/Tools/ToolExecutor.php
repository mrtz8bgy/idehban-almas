<?php

namespace App\AI\Tools;

use App\AI\Security\ApprovalService;
use App\AI\Security\Redactor;
use App\Models\Ai\AiTool;
use App\Models\Ai\AiToolExecution;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * اجرای امن ابزار — تنها مسیر اجرای ابزارها:
 *  ۱) وجود و فعال‌بودن ابزار  ۲) Scope اتصال  ۳) مجوز RBAC کاربر
 *  ۴) اعتبارسنجی ورودی  ۵) ابزار حساس ← ایجاد درخواست تأیید (بدون اجرا)
 *  ۶) اجرا + ثبت لاگ اجرا (پاک‌سازی‌شده) + Audit در خود سرویس‌ها
 */
class ToolExecutor
{
    public function __construct(
        protected ToolRegistry $registry,
        protected ApprovalService $approvals,
    ) {}

    public function execute(string $name, array $args, ToolContext $ctx): ToolResult
    {
        $started = microtime(true);
        $tool = $this->registry->find($name);

        if (! $tool) {
            return $this->finish(null, $name, $args, $ctx, new ToolResult('not_found', [], "ابزار «{$name}» وجود ندارد.", 'unknown_tool', $ctx->traceId), $started);
        }

        // کاربر غیرفعال هرگز
        if (method_exists($ctx->user, 'isActive') && ! $ctx->user->isActive()) {
            return $this->finish($tool, $name, $args, $ctx, new ToolResult('denied', [], 'حساب کاربری غیرفعال است.', 'user_inactive', $ctx->traceId), $started);
        }

        if ($reason = $this->registry->denialReason($tool, $ctx->user, $ctx->connection)) {
            return $this->finish($tool, $name, $args, $ctx, new ToolResult('denied', [], $reason, 'forbidden', $ctx->traceId), $started);
        }

        $validator = Validator::make($args, $tool->rules());
        if ($validator->fails()) {
            return $this->finish($tool, $name, $args, $ctx, new ToolResult(
                'validation_error', ['errors' => $validator->errors()->toArray()],
                'ورودی نامعتبر: '.implode(' ', $validator->errors()->all()), 'invalid_arguments', $ctx->traceId,
            ), $started);
        }
        // فقط کلیدهای تعریف‌شده در قواعد عبور می‌کنند
        $clean = $validator->validated();

        try {
            if ($ctx->approval === null && $this->registry->requiresApproval($tool)) {
                $tool->precheck($clean, $ctx);
                $approval = $this->approvals->propose($tool, $clean, $ctx);

                return $this->finish($tool, $name, $clean, $ctx, new ToolResult('pending_approval', [
                    'approval_code' => $approval->code,
                    'summary'       => $approval->summary,
                    'expires_at'    => $approval->expires_at->toIso8601String(),
                    'approve_url'   => route('admin.ai.approvals.show', $approval),
                ], 'این عملیات حساس است و اجرا نشد. درخواست تأیید با کد '.$approval->code.' ثبت شد؛ پس از بررسی جزئیات و تأیید صریح مدیر در پنل «تأیید عملیات AI» اجرا می‌شود.', null, $ctx->traceId), $started, $approval->id);
            }

            $data = $tool->handle($clean, $ctx);
            $result = new ToolResult('success', $data, null, null, $ctx->traceId);
        } catch (ToolException $e) {
            $result = new ToolResult($e->status, [], $e->getMessage(), $e->errorCode, $ctx->traceId);
        } catch (ValidationException $e) {
            $result = new ToolResult('validation_error', ['errors' => $e->errors()], implode(' ', collect($e->errors())->flatten()->all()), 'invalid_arguments', $ctx->traceId);
        } catch (ModelNotFoundException) {
            $result = new ToolResult('not_found', [], 'رکورد مورد نظر یافت نشد یا به آن دسترسی ندارید.', 'not_found', $ctx->traceId);
        } catch (Throwable $e) {
            Log::error('AI tool failure', ['tool' => $name, 'trace' => $ctx->traceId, 'error' => $e->getMessage(), 'file' => $e->getFile().':'.$e->getLine()]);
            $result = new ToolResult('error', [], 'اجرای ابزار با خطای داخلی مواجه شد. (کد پیگیری: '.$ctx->traceId.')', 'internal_error', $ctx->traceId);
        }

        return $this->finish($tool, $name, $clean, $ctx, $result, $started, $ctx->approval?->id);
    }

    protected function finish(?ToolDefinition $tool, string $name, array $args, ToolContext $ctx, ToolResult $result, float $started, ?int $approvalId = null): ToolResult
    {
        try {
            AiToolExecution::create([
                'tool_name'           => $name,
                'tool_version'        => $tool?->version,
                'channel'             => $ctx->channel,
                'connection_id'       => $ctx->connection?->id,
                'user_id'             => $ctx->user->id,
                'status'              => $result->status,
                'arguments'           => Redactor::redact($args),
                'result_summary'      => $this->summary($result),
                'error_code'          => $result->errorCode,
                'error_message'       => $result->isError() ? Redactor::scrubText((string) $result->message) : null,
                'duration_ms'         => (int) ((microtime(true) - $started) * 1000),
                'trace_id'            => $ctx->traceId,
                'approval_request_id' => $approvalId,
                'ip'                  => $ctx->ip,
                'created_at'          => now(),
            ]);
            if ($tool && $result->status === 'success') {
                AiTool::updateOrCreate(['name' => $tool->name], ['last_executed_at' => now(), 'version' => $tool->version]);
            }
        } catch (Throwable $e) {
            Log::error('AI tool execution log failed', ['error' => $e->getMessage()]);
        }

        return $result;
    }

    protected function summary(ToolResult $result): ?string
    {
        if ($result->status !== 'success') {
            return null;
        }
        $d = $result->data;
        if (isset($d['pagination']['total'])) {
            return 'تعداد نتایج: '.$d['pagination']['total'];
        }

        return mb_substr((string) ($d['message'] ?? 'اجرا شد'), 0, 500);
    }
}
