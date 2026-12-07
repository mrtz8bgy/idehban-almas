<?php

namespace App\AI\DTO;

final class EmbeddingResult
{
    /** @param  array<int, float[]>  $vectors */
    public function __construct(
        public readonly array $vectors,
        public readonly int $inputTokens,
        public readonly string $model,
    ) {}
}
