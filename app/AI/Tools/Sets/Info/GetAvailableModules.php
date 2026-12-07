<?php

namespace App\AI\Tools\Sets\Info;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;

class GetAvailableModules extends ToolDefinition
{
    public string $name = 'get_available_modules';
    public string $title = 'ماژول‌های سامانه';
    public string $description = 'فهرست ماژول‌های فعال سامانه و اینکه کاربر فعلی در هر ماژول به کدام بخش‌ها دسترسی دارد.';
    public string $group = 'info';
    public string|array $permission = 'ai.mcp.access';

    public function handle(array $args, ToolContext $ctx): array
    {
        $phase = (int) config('app.phase');
        $modules = [];
        foreach (config('modules.modules', config('modules')) as $key => $module) {
            if (! is_array($module) || ! isset($module['entities']) || ($module['phase'] ?? 0) > $phase) {
                continue;
            }
            $entities = [];
            foreach ($module['entities'] as $ek => $entity) {
                $allowed = array_values(array_filter($entity['actions'], fn ($a) => $ctx->user->can("{$key}.{$ek}.{$a}")));
                if ($allowed !== []) {
                    $entities[] = ['key' => $ek, 'title' => $entity['title'], 'your_actions' => $allowed];
                }
            }
            $modules[] = ['key' => $key, 'title' => $module['title'], 'accessible' => $entities !== [], 'entities' => $entities];
        }

        return ['modules' => $modules];
    }
}
