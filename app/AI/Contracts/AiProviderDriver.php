<?php

namespace App\AI\Contracts;

use App\AI\DTO\ChatResult;
use App\AI\DTO\EmbeddingResult;

/**
 * قرارداد Provider — هر ارائه‌دهنده جدید (در آینده) فقط باید این قرارداد را پیاده‌سازی کند.
 * خطاها باید به App\AI\Exceptions\AiException نگاشت شوند.
 */
interface AiProviderDriver
{
    /**
     * @param  array<int, array>  $messages  قالب استاندارد role/content
     * @param  array<int, array>  $tools  تعریف توابع (JSON Schema)
     */
    public function chat(string $model, array $messages, array $tools = [], array $options = []): ChatResult;

    /** @param  string[]  $inputs */
    public function embed(string $model, array $inputs): EmbeddingResult;

    /** @return array<int, array{id:string, owned_by:?string}> */
    public function listModels(): array;
}
