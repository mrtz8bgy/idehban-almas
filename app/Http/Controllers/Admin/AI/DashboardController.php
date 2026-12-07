<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Security\OAuthServer;
use App\AI\Services\AiSettings;
use App\AI\Services\UsageService;
use App\AI\Tools\ToolRegistry;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiApprovalRequest;
use App\Models\Ai\AiChatbotLead;
use App\Models\Ai\AiChatbotSession;
use App\Models\Ai\AiConnection;
use App\Models\Ai\AiKnowledgeDocument;
use App\Models\Ai\AiProvider;
use App\Models\Ai\AiToolExecution;
use App\Models\Ai\AiUsageLog;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(AiSettings $settings, UsageService $usage, ToolRegistry $registry): View
    {
        $provider = AiProvider::where('is_active', true)->orderByDesc('is_default')->first();
        $mcpUrl = config('idehban-ai.mcp_enabled') ? OAuthServer::resource() : null;
        $known = $settings->get('mcp.last_known_url');

        $executions = AiToolExecution::where('created_at', '>=', now()->subDay());
        $usageMonth = AiUsageLog::where('created_at', '>=', now()->startOfMonth());

        $daily = AiUsageLog::where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('date(created_at) d, sum(total_tokens) t')->groupBy('d')->pluck('t', 'd');
        $chart = collect(range(13, 0))->map(fn ($i) => now()->subDays($i))->map(fn ($day) => [
            'label' => j_date($day, 'm/d'), 'value' => (int) ($daily[$day->toDateString()] ?? 0),
        ])->all();

        return view('admin.ai.dashboard', [
            'status' => [
                'enabled'   => (bool) config('idehban-ai.enabled'),
                'mcp'       => (bool) config('idehban-ai.mcp_enabled'),
                'connector' => (bool) config('idehban-ai.connector_enabled'),
                'chatbot'   => config('idehban-ai.chatbot_enabled') && (bool) $settings->get('chatbot.enabled'),
                'assistant' => config('idehban-ai.assistant_enabled') && (bool) $settings->get('assistant.enabled', true),
            ],
            'provider'      => $provider,
            'mcpUrl'        => $mcpUrl,
            'urlChanged'    => $mcpUrl && $known && $known !== $mcpUrl ? $known : null,
            'connections'   => ['active' => AiConnection::where('status', 'active')->count(), 'pending' => AiConnection::where('status', 'pending')->count()],
            'tools'         => ['total' => $registry->all()->count(), 'enabled' => $registry->all()->filter(fn ($t) => $registry->isEnabled($t))->count()],
            'exec24'        => ['total' => (clone $executions)->count(), 'errors' => (clone $executions)->whereIn('status', ['error', 'denied'])->count()],
            'approvals'     => AiApprovalRequest::where('status', 'pending')->where('expires_at', '>', now())->count(),
            'chatbot'       => ['sessions_today' => AiChatbotSession::whereDate('created_at', today())->count(), 'leads_month' => AiChatbotLead::where('created_at', '>=', now()->startOfMonth())->count()],
            'knowledge'     => ['ready' => AiKnowledgeDocument::where('status', 'ready')->count(), 'failed' => AiKnowledgeDocument::where('status', 'failed')->count()],
            'usage'         => [
                'tokens'   => (int) (clone $usageMonth)->sum('total_tokens'),
                'requests' => (clone $usageMonth)->count(),
                'errors'   => (clone $usageMonth)->where('status', 'error')->count(),
                'cost'     => $usage->monthCost(),
                'budget'   => $usage->budget(),
                'currency' => $settings->get('usage.currency', 'USD'),
                'unrated'  => (clone $usageMonth)->where('status', 'success')->whereNull('estimated_cost')->count(),
            ],
            'chart'         => $chart,
            'recentErrors'  => AiToolExecution::whereIn('status', ['error', 'denied'])->latest('id')->take(6)->get(),
        ]);
    }
}
