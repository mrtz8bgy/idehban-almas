<?php

namespace App\Services\Core;

use App\Models\SystemSetting;

/**
 * سرویس تنظیمات — مقادیر از جدول system_settings با کش درون‌درخواستی.
 * کلیدها فقط از whitelist تعریف‌شده در config/settings.php قابل تغییرند.
 */
class SettingsService
{
    protected array $cache = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        $row = SystemSetting::query()->where('key', $key)->first();

        if ($row === null) {
            $value = $default ?? config("settings.flat.$key.default");
        } else {
            $value = $this->cast($row->value, $row->type);
        }

        return $this->cache[$key] = $value;
    }

    public function set(string $key, mixed $value, ?int $updatedBy = null): void
    {
        $def = config("settings.flat.$key");
        if ($def === null) {
            throw new \InvalidArgumentException("کلید تنظیم نامعتبر: {$key}");
        }

        $stored = match ($def['type']) {
            'bool'  => $value ? '1' : '0',
            'int'   => (string) (int) $value,
            default => (string) $value,
        };

        SystemSetting::updateOrCreate(
            ['key' => $key],
            [
                'value'      => $stored,
                'group'      => $def['group'],
                'type'       => $def['type'],
                'updated_by' => $updatedBy,
            ],
        );

        $this->cache[$key] = $this->cast($stored, $def['type']);
    }

    /** همه مقادیر یک گروه برای نمایش در فرم */
    public function groupValues(string $groupKey): array
    {
        $out = [];
        foreach (config("settings.groups.$groupKey.settings") as $key => $def) {
            $out[$key] = [
                'value' => $this->get($key),
                'def'   => $def,
            ];
        }

        return $out;
    }

    protected function cast(?string $value, string $type): mixed
    {
        return match ($type) {
            'bool'  => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'int'   => (int) $value,
            default => $value,
        };
    }
}
