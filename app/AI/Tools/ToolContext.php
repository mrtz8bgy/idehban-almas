<?php

namespace App\AI\Tools;

use App\Models\Ai\AiApprovalRequest;
use App\Models\Ai\AiConnection;
use App\Models\User;

/** زمینه اجرای ابزار: کاربر، کانال، اتصال و شناسه پیگیری */
final class ToolContext
{
    public const CHANNEL_MCP = 'mcp';
    public const CHANNEL_ASSISTANT = 'assistant';
    public const CHANNEL_PANEL_TEST = 'panel_test';
    public const CHANNEL_APPROVAL = 'approval';

    public function __construct(
        public readonly User $user,
        public readonly string $channel,
        public readonly string $traceId,
        public readonly ?AiConnection $connection = null,
        public readonly ?AiApprovalRequest $approval = null,
        public readonly ?string $ip = null,
    ) {}

    public function withApproval(AiApprovalRequest $approval): self
    {
        return new self($this->user, self::CHANNEL_APPROVAL, $this->traceId, $this->connection, $approval, $this->ip);
    }
}
