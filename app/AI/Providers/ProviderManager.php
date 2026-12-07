<?php

namespace App\AI\Providers;

use App\AI\Contracts\AiProviderDriver;
use App\AI\Exceptions\AiException;
use App\Models\Ai\AiProvider;

/**
 * ساخت درایور مناسب برای هر Provider — افزودن Provider جدید = افزودن یک case + کلاس درایور.
 */
class ProviderManager
{
    /** درایورهای پشتیبانی‌شده (فاز اول: OpenAI) */
    public const DRIVERS = [
        'openai' => 'OpenAI API',
    ];

    /** @var array<int, AiProviderDriver> */
    protected array $resolved = [];

    /** @var (callable(AiProvider):AiProviderDriver)|null برای تست */
    protected static $fakeResolver = null;

    public static function fake(callable $resolver): void
    {
        static::$fakeResolver = $resolver;
    }

    public static function clearFake(): void
    {
        static::$fakeResolver = null;
    }

    public function driver(AiProvider $provider): AiProviderDriver
    {
        if (static::$fakeResolver) {
            return (static::$fakeResolver)($provider);
        }

        return $this->resolved[$provider->id] ??= match ($provider->driver) {
            'openai' => new OpenAiProvider($provider),
            default  => throw AiException::make('provider_missing', technical: "Unknown driver {$provider->driver}"),
        };
    }

    public function default(): AiProvider
    {
        $provider = AiProvider::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('id')->first();
        if (! $provider) {
            throw AiException::make('provider_missing');
        }

        return $provider;
    }
}
