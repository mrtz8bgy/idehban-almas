<?php

namespace App\Console\Commands;

use App\AI\Security\ApprovalService;
use App\Models\Ai\AiChatbotMessage;
use App\Models\Ai\AiChatbotSession;
use App\Models\Ai\AiConversation;
use App\Models\Ai\AiMessage;
use App\Models\Ai\AiOAuthCode;
use App\Models\Ai\AiToken;
use App\Models\Ai\AiToolExecution;
use App\Models\Ai\AiUsageLog;
use Illuminate\Console\Command;

/**
 * پاک‌سازی دوره‌ای داده‌های AI طبق سیاست نگهداری (config idehban-ai.retention)
 * + منقضی‌کردن درخواست‌های تأیید و حذف کدها/توکن‌های OAuth منقضی‌شده.
 */
class AiPrune extends Command
{
    protected $signature = 'ai:prune {--dry-run : فقط شمارش، بدون حذف}';

    protected $description = 'پاک‌سازی داده‌های قدیمی هوش مصنوعی طبق سیاست نگهداری';

    public function handle(ApprovalService $approvals): int
    {
        $dry = (bool) $this->option('dry-run');
        $r = config('idehban-ai.retention');
        $report = [];

        $report['approvals_expired'] = $dry ? 0 : $approvals->expireStale();

        $q = AiToolExecution::where('created_at', '<', now()->subDays((int) $r['tool_executions']));
        $report['tool_executions'] = $dry ? $q->count() : $q->delete();

        $q = AiUsageLog::where('created_at', '<', now()->subDays((int) $r['usage_logs']));
        $report['usage_logs'] = $dry ? $q->count() : $q->delete();

        $sessions = AiChatbotSession::withTrashed()->where('updated_at', '<', now()->subDays((int) $r['chatbot_sessions']));
        $report['chatbot_sessions'] = (clone $sessions)->count();
        if (! $dry) {
            (clone $sessions)->select('id')->chunkById(500, function ($chunk) {
                AiChatbotMessage::whereIn('session_id', $chunk->pluck('id'))->delete();
                AiChatbotSession::withTrashed()->whereIn('id', $chunk->pluck('id'))->forceDelete();
            });
        }

        $convs = AiConversation::withTrashed()->where('updated_at', '<', now()->subDays((int) $r['assistant_conversations']));
        $report['assistant_conversations'] = (clone $convs)->count();
        if (! $dry) {
            (clone $convs)->select('id')->chunkById(500, function ($chunk) {
                AiMessage::whereIn('conversation_id', $chunk->pluck('id'))->delete();
                AiConversation::withTrashed()->whereIn('id', $chunk->pluck('id'))->forceDelete();
            });
        }

        // کدهای مجوز منقضی/مصرف‌شده و توکن‌هایی که بیش از ۳۰ روز از انقضا/ابطالشان گذشته
        $q = AiOAuthCode::where('expires_at', '<', now()->subDay());
        $report['oauth_codes'] = $dry ? $q->count() : $q->delete();
        $q = AiToken::where(fn ($w) => $w->where('expires_at', '<', now()->subDays(30))->orWhere('revoked_at', '<', now()->subDays(30)));
        $report['oauth_tokens'] = $dry ? $q->count() : $q->delete();

        foreach ($report as $k => $v) {
            $this->line(str_pad($k, 26).': '.$v);
        }
        $this->info($dry ? 'شمارش انجام شد (بدون حذف).' : 'پاک‌سازی انجام شد.');

        return self::SUCCESS;
    }
}
