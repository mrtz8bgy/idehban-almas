<?php

namespace App\AI\Tools\Sets\Settings;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Services\Core\SettingsService;
use Illuminate\Validation\Rule;

/** خواندن تنظیمات رجیستری‌شده سامانه (فقط‌خواندنی؛ تغییر تنظیمات از MCP ارائه نمی‌شود) */
class GetSettings extends ToolDefinition
{
    public string $name = 'get_settings';
    public string $title = 'تنظیمات سامانه';
    public string $description = 'خواندن تنظیمات سامانه بر اساس گروه: general (سایت)، mlm (کسب‌وکار: انتساب، پورسانت، برداشت)، security (امنیتی). فقط خواندنی.';
    public string $group = 'settings';
    public string|array $permission = ['ai.mcp.access', 'system.setting.view'];

    public function properties(): array
    {
        return ['group' => ['type' => 'string', 'enum' => array_keys(config('settings.groups', []))]];
    }

    public function rules(): array
    {
        return ['group' => ['nullable', Rule::in(array_keys(config('settings.groups', [])))]];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $svc = app(SettingsService::class);
        $groups = isset($args['group']) ? [$args['group']] : array_keys(config('settings.groups', []));
        $out = [];
        foreach ($groups as $g) {
            $out[$g] = [
                'title'    => config("settings.groups.$g.title"),
                'settings' => collect($svc->groupValues($g))->map(fn ($s, $k) => ['title' => $s['def']['title'] ?? $k, 'value' => $s['value']])->all(),
            ];
        }

        return ['groups' => $out];
    }
}
