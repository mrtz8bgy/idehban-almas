<?php

use App\AI\MCP\AuthenticateMcp;
use App\AI\MCP\IdehbanMcpServer;
use App\Http\Controllers\Admin\AI as AdminAi;
use App\Http\Controllers\AI\ChatbotController;
use App\Http\Controllers\AI\OAuthController;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| ماژول هوش مصنوعی — مسیرها
|--------------------------------------------------------------------------
| همه مسیرها نسبت به ریشه نصب برنامه‌اند و از config/idehban-ai.php خوانده می‌شوند.
| هیچ دامنه یا زیرپوشه‌ای (مثل /almas) hardcode نشده است.
*/

$mcpPath = config('idehban-ai.mcp_path', 'mcp');
$oauth = config('idehban-ai.oauth_prefix', 'oauth');
$api = config('idehban-ai.api_prefix', 'ai');

/* ---------------------------------------------------------------- MCP + OAuth (بدون Session/CSRF) */
if (config('idehban-ai.mcp_enabled')) {
    Mcp::web($mcpPath, IdehbanMcpServer::class)
        ->middleware([AuthenticateMcp::class])
        ->name('ai.mcp');

    Route::middleware([SubstituteBindings::class])->group(function () use ($mcpPath) {
        // RFC 9728 — هم مسیر ریشه و هم مسیر مبتنی بر مسیر منبع
        Route::get('.well-known/oauth-protected-resource', [OAuthController::class, 'protectedResource'])->name('ai.oauth.protected-resource');
        Route::get('.well-known/oauth-protected-resource/'.$mcpPath, [OAuthController::class, 'protectedResource'])->name('ai.oauth.protected-resource.path');
        // RFC 8414 / OIDC Discovery (برای کلاینت‌هایی که issuer دارای مسیر را این‌گونه کشف می‌کنند)
        Route::get('.well-known/oauth-authorization-server', [OAuthController::class, 'authorizationServer'])->name('ai.oauth.metadata');
        Route::get('.well-known/openid-configuration', [OAuthController::class, 'authorizationServer'])->name('ai.oauth.openid-configuration');
    });
}

if (config('idehban-ai.mcp_enabled') && config('idehban-ai.connector_enabled')) {
    Route::prefix($oauth)->middleware(['throttle:ai-oauth'])->group(function () {
        Route::post('token', [OAuthController::class, 'token'])->name('ai.oauth.token');
        Route::post('register', [OAuthController::class, 'register'])->name('ai.oauth.register');
        Route::post('revoke', [OAuthController::class, 'revoke'])->name('ai.oauth.revoke');
    });

    Route::prefix($oauth)->middleware(['web', 'auth', 'active'])->group(function () {
        Route::get('authorize', [OAuthController::class, 'authorize'])->name('ai.oauth.authorize');
        Route::post('authorize', [OAuthController::class, 'approve'])->middleware('throttle:ai-oauth')->name('ai.oauth.approve');
    });
}

/* ---------------------------------------------------------------- چت‌بات عمومی (Session + CSRF، بدون ورود) */
Route::middleware(['web'])->prefix($api.'/chatbot')->name('ai.chatbot.')->group(function () {
    Route::get('session', [ChatbotController::class, 'session'])->name('session');
    Route::post('message', [ChatbotController::class, 'message'])->middleware('throttle:ai-chatbot')->name('message');
    Route::post('lead', [ChatbotController::class, 'lead'])->middleware('throttle:ai-chatbot')->name('lead');
    Route::post('reset', [ChatbotController::class, 'reset'])->name('reset');
});

/* ---------------------------------------------------------------- پنل مدیریت هوش مصنوعی */
Route::middleware(['web', 'auth', 'active'])->prefix('admin/ai')->name('admin.ai.')->group(function () {
    Route::get('/', [AdminAi\DashboardController::class, 'index'])->middleware('permission:ai.dashboard.view')->name('dashboard');

    // دستیار مدیریتی داخل پنل
    Route::get('assistant', [AdminAi\AssistantController::class, 'index'])->middleware('permission:ai.assistant.access')->name('assistant.index');
    Route::post('assistant/message', [AdminAi\AssistantController::class, 'message'])->middleware(['permission:ai.assistant.access', 'throttle:ai-assistant'])->name('assistant.message');

    // اتصال‌ها (OAuth / ChatGPT)
    Route::get('connections', [AdminAi\ConnectionController::class, 'index'])->middleware('permission:ai.connection.view')->name('connections.index');
    Route::get('connections/create', [AdminAi\ConnectionController::class, 'create'])->middleware('permission:ai.connection.manage')->name('connections.create');
    Route::post('connections', [AdminAi\ConnectionController::class, 'store'])->middleware('permission:ai.connection.manage')->name('connections.store');
    Route::get('connections/{connection}', [AdminAi\ConnectionController::class, 'show'])->middleware('permission:ai.connection.view')->name('connections.show');
    Route::put('connections/{connection}', [AdminAi\ConnectionController::class, 'update'])->middleware('permission:ai.connection.manage')->name('connections.update');
    Route::post('connections/{connection}/status', [AdminAi\ConnectionController::class, 'status'])->middleware('permission:ai.connection.manage')->name('connections.status');
    Route::post('connections/{connection}/rotate', [AdminAi\ConnectionController::class, 'rotate'])->middleware('permission:ai.connection.manage')->name('connections.rotate');
    Route::post('connections/{connection}/revoke', [AdminAi\ConnectionController::class, 'revokeTokens'])->middleware('permission:ai.connection.manage')->name('connections.revoke');
    Route::delete('connections/{connection}', [AdminAi\ConnectionController::class, 'destroy'])->middleware('permission:ai.connection.manage')->name('connections.destroy');
    Route::post('connections-check/url', [AdminAi\ConnectionController::class, 'acknowledgeUrl'])->middleware('permission:ai.connection.manage')->name('connections.ack-url');

    // ابزارهای MCP
    Route::get('tools', [AdminAi\ToolController::class, 'index'])->middleware('permission:ai.tool.view')->name('tools.index');
    Route::get('tools/{tool}', [AdminAi\ToolController::class, 'show'])->middleware('permission:ai.tool.view')->name('tools.show');
    Route::put('tools/{tool}', [AdminAi\ToolController::class, 'update'])->middleware('permission:ai.tool.manage')->name('tools.update');
    Route::post('tools/{tool}/test', [AdminAi\ToolController::class, 'test'])->middleware('permission:ai.tool.manage')->name('tools.test');

    // تأیید عملیات حساس
    Route::get('approvals', [AdminAi\ApprovalController::class, 'index'])->middleware('permission:ai.approval.view')->name('approvals.index');
    Route::get('approvals/{approval}', [AdminAi\ApprovalController::class, 'show'])->middleware('permission:ai.approval.view')->name('approvals.show');
    Route::post('approvals/{approval}/approve', [AdminAi\ApprovalController::class, 'approve'])->middleware('permission:ai.approval.approve')->name('approvals.approve');
    Route::post('approvals/{approval}/reject', [AdminAi\ApprovalController::class, 'reject'])->middleware('permission:ai.approval.approve')->name('approvals.reject');

    // Provider و مدل‌ها
    Route::get('providers', [AdminAi\ProviderController::class, 'index'])->middleware('permission:ai.provider.view')->name('providers.index');
    Route::get('providers/create', [AdminAi\ProviderController::class, 'create'])->middleware('permission:ai.provider.manage')->name('providers.create');
    Route::post('providers', [AdminAi\ProviderController::class, 'store'])->middleware('permission:ai.provider.manage')->name('providers.store');
    Route::get('providers/{provider}/edit', [AdminAi\ProviderController::class, 'edit'])->middleware('permission:ai.provider.manage')->name('providers.edit');
    Route::put('providers/{provider}', [AdminAi\ProviderController::class, 'update'])->middleware('permission:ai.provider.manage')->name('providers.update');
    Route::delete('providers/{provider}', [AdminAi\ProviderController::class, 'destroy'])->middleware('permission:ai.provider.manage')->name('providers.destroy');
    Route::post('providers/{provider}/test', [AdminAi\ProviderController::class, 'test'])->middleware('permission:ai.provider.manage')->name('providers.test');
    Route::post('providers/{provider}/sync', [AdminAi\ProviderController::class, 'sync'])->middleware('permission:ai.provider.manage')->name('providers.sync');
    Route::post('models/{model}/rates', [AdminAi\ProviderController::class, 'storeRate'])->middleware('permission:ai.usage.manage')->name('models.rates.store');
    Route::post('models/{model}/toggle', [AdminAi\ProviderController::class, 'toggleModel'])->middleware('permission:ai.provider.manage')->name('models.toggle');

    // پایگاه دانش
    Route::get('knowledge', [AdminAi\KnowledgeController::class, 'index'])->middleware('permission:ai.knowledge.view')->name('knowledge.index');
    Route::get('knowledge/create', [AdminAi\KnowledgeController::class, 'create'])->middleware('permission:ai.knowledge.manage')->name('knowledge.create');
    Route::post('knowledge', [AdminAi\KnowledgeController::class, 'store'])->middleware('permission:ai.knowledge.manage')->name('knowledge.store');
    Route::get('knowledge/{document}/edit', [AdminAi\KnowledgeController::class, 'edit'])->middleware('permission:ai.knowledge.manage')->name('knowledge.edit');
    Route::put('knowledge/{document}', [AdminAi\KnowledgeController::class, 'update'])->middleware('permission:ai.knowledge.manage')->name('knowledge.update');
    Route::delete('knowledge/{document}', [AdminAi\KnowledgeController::class, 'destroy'])->middleware('permission:ai.knowledge.manage')->name('knowledge.destroy');
    Route::post('knowledge/{document}/reprocess', [AdminAi\KnowledgeController::class, 'reprocess'])->middleware('permission:ai.knowledge.manage')->name('knowledge.reprocess');
    Route::post('knowledge-categories', [AdminAi\KnowledgeController::class, 'storeCategory'])->middleware('permission:ai.knowledge.manage')->name('knowledge.categories.store');
    Route::delete('knowledge-categories/{category}', [AdminAi\KnowledgeController::class, 'destroyCategory'])->middleware('permission:ai.knowledge.manage')->name('knowledge.categories.destroy');
    Route::post('knowledge-search', [AdminAi\KnowledgeController::class, 'search'])->middleware('permission:ai.knowledge.view')->name('knowledge.search');

    // چت‌بات مشتریان
    Route::get('chatbot', [AdminAi\ChatbotSettingsController::class, 'edit'])->middleware('permission:ai.chatbot.manage')->name('chatbot.edit');
    Route::put('chatbot', [AdminAi\ChatbotSettingsController::class, 'update'])->middleware('permission:ai.chatbot.manage')->name('chatbot.update');

    // مکالمات (مدیریتی و مشتریان کاملاً جدا)
    Route::get('conversations', [AdminAi\ConversationController::class, 'index'])->middleware('permission:ai.conversation.view')->name('conversations.index');
    Route::get('conversations/assistant/{conversation}', [AdminAi\ConversationController::class, 'show'])->middleware('permission:ai.conversation.view')->name('conversations.show');
    Route::get('conversations/chatbot/{session}', [AdminAi\ConversationController::class, 'chatbot'])->middleware('permission:ai.conversation.view')->name('conversations.chatbot');
    Route::delete('conversations/assistant/{conversation}', [AdminAi\ConversationController::class, 'destroy'])->middleware('permission:ai.conversation.delete')->name('conversations.destroy');
    Route::delete('conversations/chatbot/{session}', [AdminAi\ConversationController::class, 'destroyChatbot'])->middleware('permission:ai.conversation.delete')->name('conversations.chatbot.destroy');

    // مصرف و هزینه
    Route::get('usage', [AdminAi\UsageController::class, 'index'])->middleware('permission:ai.usage.view')->name('usage.index');
    Route::put('usage/budget', [AdminAi\UsageController::class, 'updateBudget'])->middleware('permission:ai.usage.manage')->name('usage.budget');
});

// نام پیشنهادی سند (ai.admin.dashboard) — هدایت به نام استاندارد پروژه
Route::middleware(['web', 'auth', 'active', 'permission:ai.dashboard.view'])
    ->get('admin/ai-dashboard', fn () => redirect()->route('admin.ai.dashboard'))->name('ai.admin.dashboard');
