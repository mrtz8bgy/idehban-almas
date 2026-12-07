<?php

namespace App\AI\Tools;

/** نتیجه استاندارد اجرای ابزار — برای MCP، دستیار مدیریتی و پنل یکسان است */
final class ToolResult
{
    public function __construct(
        public readonly string $status,          // success|error|denied|validation_error|pending_approval|not_found|rate_limited
        public readonly array $data = [],
        public readonly ?string $message = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $traceId = null,
    ) {}

    public static function ok(array $data, ?string $message = null): self
    {
        return new self('success', $data, $message);
    }

    public function isError(): bool
    {
        return ! in_array($this->status, ['success', 'pending_approval'], true);
    }

    public function toArray(): array
    {
        return array_filter([
            'status'     => $this->status,
            'message'    => $this->message,
            'error_code' => $this->errorCode,
            'trace_id'   => $this->traceId,
            'data'       => $this->data === [] ? null : $this->data,
        ], fn ($v) => $v !== null);
    }
}
