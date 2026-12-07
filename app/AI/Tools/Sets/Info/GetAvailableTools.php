<?php

namespace App\AI\Tools\Sets\Info;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolRegistry;

class GetAvailableTools extends ToolDefinition
{
    public string $name = 'get_available_tools';
    public string $title = 'ابزارهای در دسترس';
    public string $description = 'فهرست ابزارهای قابل استفاده برای کاربر و اتصال فعلی، ابزارهای نیازمند تأیید، و قابلیت‌هایی که در سامانه وجود ندارند (پیاده‌سازی‌نشده).';
    public string $group = 'info';
    public string|array $permission = 'ai.mcp.access';

    public function handle(array $args, ToolContext $ctx): array
    {
        $registry = app(ToolRegistry::class);
        $tools = $registry->availableFor($ctx->user, $ctx->connection)->map(fn ($t) => [
            'name'              => $t->name,
            'title'             => $t->title,
            'group'             => ToolRegistry::GROUPS[$t->group] ?? $t->group,
            'read_only'         => $t->readOnly,
            'requires_approval' => $registry->requiresApproval($t),
        ])->values()->all();

        return [
            'tools'           => $tools,
            'not_implemented' => collect(ToolRegistry::NOT_IMPLEMENTED)->map(fn ($why, $name) => ['tools' => $name, 'reason' => $why])->values()->all(),
        ];
    }
}
