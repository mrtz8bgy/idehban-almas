<?php

namespace App\Providers;

use App\AI\MCP\AuthenticateMcp;
use App\AI\Providers\ProviderManager;
use App\AI\Services\AiSettings;
use App\AI\Tools\ToolRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Middleware\AddWwwAuthenticateHeader;

/**
 * ثبت ماژول هوش مصنوعی — افزودنی و مستقل؛ با AI_ENABLED=false هیچ route/ویجتی ثبت نمی‌شود.
 */
class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('idehban-ai.php'), 'idehban-ai');
        $this->app->singleton(ProviderManager::class);
        $this->app->singleton(AiSettings::class);
        $this->app->singleton(ToolRegistry::class);
    }

    public function boot(): void
    {
        // Originهای مجاز MCP (پکیج laravel/mcp از config('mcp.allowed_origins') + APP_URL استفاده می‌کند)
        config(['mcp.allowed_origins' => array_values(array_unique(array_merge(
            (array) config('mcp.allowed_origins', []),
            ['https://chatgpt.com', 'https://chat.openai.com'],
            (array) config('idehban-ai.allowed_origins', []),
        )))]);

        AddWwwAuthenticateHeader::resolveResourceMetadataUrlUsing(fn () => AuthenticateMcp::resourceMetadataUrl());

        RateLimiter::for('ai-oauth', fn (Request $r) => Limit::perMinute((int) config('idehban-ai.rate_limit.oauth', 20))->by('oauth|'.$r->ip()));
        RateLimiter::for('ai-chatbot', fn (Request $r) => Limit::perMinute((int) config('idehban-ai.rate_limit.chatbot', 12))->by('chatbot|'.$r->ip()));
        RateLimiter::for('ai-assistant', fn (Request $r) => Limit::perMinute((int) config('idehban-ai.rate_limit.assistant', 20))->by('assistant|'.($r->user()?->id ?: $r->ip())));

        if (config('idehban-ai.enabled')) {
            $this->loadRoutesFrom(base_path('routes/ai.php'));
        }

        // ویجت چت‌بات در قالب عمومی (فقط وقتی فعال است رندر می‌شود)
        View::composer('ai.chatbot.widget', function ($view) {
            $settings = app(AiSettings::class);
            $view->with('chatbotSettings', [
                'title'   => $settings->get('chatbot.title'),
                'welcome' => $settings->get('chatbot.welcome'),
                'consent' => $settings->get('chatbot.consent_text'),
            ]);
        });
    }
}
