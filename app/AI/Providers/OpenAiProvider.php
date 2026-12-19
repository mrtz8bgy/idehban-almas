<?php

namespace App\AI\Providers;

use App\AI\Contracts\AiProviderDriver;
use App\AI\DTO\ChatResult;
use App\AI\DTO\EmbeddingResult;
use App\AI\Exceptions\AiException;
use App\Models\Ai\AiProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * پیاده‌سازی OpenAI API (Chat Completions، Embeddings، Models) با HTTP Client خود لاراول.
 * آدرس پایه قابل تنظیم است (برای سازگاری با Endpointهای سازگار OpenAI در صورت نیاز مدیر).
 */
class OpenAiProvider implements AiProviderDriver
{
    public const DEFAULT_BASE_URL = 'https://api.openai.com/v1';

    public function __construct(protected AiProvider $provider) {}

    protected function client(): PendingRequest
    {
        if (! $this->provider->hasKey()) {
            throw AiException::make('invalid_key', technical: 'API key is empty');
        }

        $headers = [];
        if ($this->provider->organization) {
            $headers['OpenAI-Organization'] = $this->provider->organization;
        }

        return Http::baseUrl(rtrim($this->provider->base_url ?: self::DEFAULT_BASE_URL, '/'))
            ->withToken($this->provider->api_key)
            ->withHeaders($headers)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(config('idehban-ai.connect_timeout', 10))
            ->timeout(config('idehban-ai.request_timeout', 45));
    }

    public function chat(string $model, array $messages, array $tools = [], array $options = []): ChatResult
    {
        $payload = ['model' => $model, 'messages' => $messages];
        if ($tools !== []) {
            $payload['tools'] = array_map(fn ($t) => ['type' => 'function', 'function' => $t], $tools);
            $payload['tool_choice'] = 'auto';
        }
        if ($tools !== [] && $model === 'gpt-6-luna') {
            $payload['reasoning_effort'] = 'none';
        }
        if (isset($options['max_tokens'])) {
            $payload['max_completion_tokens'] = (int) $options['max_tokens'];
        }

        $json = $this->send('post', 'chat/completions', $payload);

        $choice = $json['choices'][0] ?? null;
        $message = $choice['message'] ?? null;
        if (! is_array($message)) {
            throw AiException::make('incomplete_response', technical: 'No choices in response');
        }

        $toolCalls = [];
        foreach ($message['tool_calls'] ?? [] as $call) {
            if (($call['type'] ?? '') !== 'function') {
                continue;
            }
            $args = json_decode($call['function']['arguments'] ?? '{}', true);
            $toolCalls[] = [
                'id'        => (string) ($call['id'] ?? ''),
                'name'      => (string) ($call['function']['name'] ?? ''),
                'arguments' => is_array($args) ? $args : [],
            ];
        }

        $content = (string) ($message['content'] ?? '');
        if ($content === '' && $toolCalls === []) {
            throw AiException::make('incomplete_response', technical: 'Empty assistant message; finish='.($choice['finish_reason'] ?? '?'));
        }

        return new ChatResult(
            content: $content,
            toolCalls: $toolCalls,
            inputTokens: (int) ($json['usage']['prompt_tokens'] ?? 0),
            outputTokens: (int) ($json['usage']['completion_tokens'] ?? 0),
            model: (string) ($json['model'] ?? $model),
            finishReason: $choice['finish_reason'] ?? null,
            rawAssistantMessage: array_filter([
                'role'       => 'assistant',
                'content'    => $message['content'] ?? null,
                'tool_calls' => $message['tool_calls'] ?? null,
            ], fn ($v) => $v !== null),
        );
    }

    public function embed(string $model, array $inputs): EmbeddingResult
    {
        $json = $this->send('post', 'embeddings', ['model' => $model, 'input' => array_values($inputs)]);

        $vectors = [];
        foreach ($json['data'] ?? [] as $row) {
            $vectors[(int) ($row['index'] ?? count($vectors))] = $row['embedding'] ?? [];
        }
        ksort($vectors);

        if (count($vectors) !== count($inputs)) {
            throw AiException::make('embedding_failed', technical: 'Embedding count mismatch');
        }

        return new EmbeddingResult(array_values($vectors), (int) ($json['usage']['prompt_tokens'] ?? 0), (string) ($json['model'] ?? $model));
    }

    public function listModels(): array
    {
        $json = $this->send('get', 'models');

        return collect($json['data'] ?? [])
            ->map(fn ($m) => ['id' => (string) ($m['id'] ?? ''), 'owned_by' => $m['owned_by'] ?? null])
            ->filter(fn ($m) => $m['id'] !== '')
            ->sortBy('id')->values()->all();
    }

    protected function send(string $method, string $uri, array $payload = []): array
    {
        $traceId = AiException::newTraceId();
        $attempts = max(0, (int) config('idehban-ai.max_retries', 1)) + 1;

        for ($i = 1; $i <= $attempts; $i++) {
            try {
                /** @var Response $response */
                $response = $method === 'get'
                    ? $this->client()->get($uri)
                    : $this->client()->post($uri, $payload);
            } catch (ConnectionException $e) {
                $timeout = str_contains(strtolower($e->getMessage()), 'timed out');
                if ($i < $attempts && ! $timeout) {
                    usleep(300_000);
                    continue;
                }
                Log::warning('AI provider connection failure', ['trace' => $traceId, 'error' => $e->getMessage()]);
                throw AiException::make($timeout ? 'timeout' : 'connection_failed', $traceId, $e);
            }

            if ($response->successful()) {
                $json = $response->json();
                if (! is_array($json)) {
                    throw AiException::make('incomplete_response', $traceId);
                }

                return $json;
            }

            $status = $response->status();
            $code = (string) data_get($response->json(), 'error.code', '');
            $type = (string) data_get($response->json(), 'error.type', '');

            // خطاهای موقت سرور: یک بار تلاش مجدد
            if ($status >= 500 && $i < $attempts) {
                usleep(500_000);
                continue;
            }

            Log::warning('AI provider error', ['trace' => $traceId, 'status' => $status, 'code' => $code, 'type' => $type,
                'message' => mb_substr((string) data_get($response->json(), 'error.message', ''), 0, 300)]);

            $mapped = match (true) {
                $status === 401                                         => 'invalid_key',
                $code === 'unsupported_country_region_territory'        => 'unsupported_region',
                $status === 429 && ($code === 'insufficient_quota' || $type === 'insufficient_quota') => 'quota_exceeded',
                $status === 429                                         => 'rate_limited',
                $status === 403                                         => 'invalid_key',
                default                                                 => 'provider_error',
            };

            throw AiException::make($mapped, $traceId, technical: "HTTP {$status} {$code}");
        }

        throw AiException::make('provider_error', $traceId);
    }
}
