<?php

namespace App\AI\Services;

use App\AI\DTO\ChatResult;
use App\AI\DTO\EmbeddingResult;
use App\AI\Exceptions\AiException;
use App\AI\Providers\ProviderManager;
use App\Models\Ai\AiProvider;
use Throwable;

/**
 * درگاه مرکزی فراخوانی مدل‌ها — همه بخش‌ها (چت‌بات، دستیار، RAG) فقط از این کلاس استفاده می‌کنند تا
 * کنترل فعال‌بودن، سقف مصرف، ثبت مصرف/هزینه و نگاشت خطا یکجا انجام شود.
 */
class AiGateway
{
    public function __construct(
        protected ProviderManager $providers,
        protected UsageService $usage,
        protected AiSettings $settings,
    ) {}

    public static function enabled(): bool
    {
        return (bool) config('idehban-ai.enabled');
    }

    /**
     * @param  array{purpose:string, user_id?:int|null, chatbot_session_id?:int|null, conversation_id?:int|null}  $context
     */
    public function chat(?string $model, array $messages, array $tools, array $context, array $options = []): ChatResult
    {
        if (! self::enabled()) {
            throw AiException::make('disabled');
        }

        $provider = $this->providers->default();
        $model = $this->resolveModel($model, $provider);
        $this->usage->guardBudget();

        $started = microtime(true);
        try {
            $result = $this->providers->driver($provider)->chat($model, $messages, $tools, $options);
        } catch (AiException $e) {
            $this->logFailure($provider, $model, $context, $e, $started);
            throw $e;
        } catch (Throwable $e) {
            $ex = AiException::make('provider_error', previous: $e, technical: $e->getMessage());
            $this->logFailure($provider, $model, $context, $ex, $started);
            report($e);
            throw $ex;
        }

        $this->usage->record($context + [
            'provider_id'   => $provider->id,
            'model_name'    => $result->model ?: $model,
            'input_tokens'  => $result->inputTokens,
            'output_tokens' => $result->outputTokens,
            'latency_ms'    => (int) ((microtime(true) - $started) * 1000),
        ]);

        return $result;
    }

    public function embed(string $model, array $inputs, array $context): EmbeddingResult
    {
        if (! self::enabled()) {
            throw AiException::make('disabled');
        }

        $provider = $this->providers->default();
        $this->usage->guardBudget();
        $started = microtime(true);

        try {
            $result = $this->providers->driver($provider)->embed($model, $inputs);
        } catch (AiException $e) {
            $this->logFailure($provider, $model, $context + ['purpose' => 'embedding'], $e, $started);
            throw $e;
        }

        $this->usage->record($context + [
            'purpose'      => 'embedding',
            'provider_id'  => $provider->id,
            'model_name'   => $result->model ?: $model,
            'input_tokens' => $result->inputTokens,
            'latency_ms'   => (int) ((microtime(true) - $started) * 1000),
        ]);

        return $result;
    }

    public function resolveModel(?string $model, ?AiProvider $provider = null): string
    {
        $model = $model ?: config('idehban-ai.default_model') ?: ($provider ?? $this->providers->default())->setting('default_model');
        if (! $model) {
            throw AiException::make('model_missing');
        }

        return $model;
    }

    protected function logFailure(AiProvider $provider, string $model, array $context, AiException $e, float $started): void
    {
        $this->usage->record($context + [
            'provider_id' => $provider->id,
            'model_name'  => $model,
            'status'      => 'error',
            'error_code'  => $e->errorCode,
            'trace_id'    => $e->traceId,
            'latency_ms'  => (int) ((microtime(true) - $started) * 1000),
        ]);
    }
}
