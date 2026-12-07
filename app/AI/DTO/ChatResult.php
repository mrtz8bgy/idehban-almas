<?php

namespace App\AI\DTO;

/** نتیجه یک فراخوانی چت */
final class ChatResult
{
    /**
     * @param  array<int, array{id:string,name:string,arguments:array}>  $toolCalls
     */
    public function __construct(
        public readonly string $content,
        public readonly array $toolCalls,
        public readonly int $inputTokens,
        public readonly int $outputTokens,
        public readonly string $model,
        public readonly ?string $finishReason = null,
        public readonly array $rawAssistantMessage = [],
    ) {}
}
