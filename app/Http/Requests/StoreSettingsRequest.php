<?php

namespace App\Http\Requests;

use App\Services\Core\SettingsService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * اعتبارسنجی داینامیک تنظیمات بر اساس whitelist تعریف‌شده در config/settings.php
 */
class StoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('system.setting.manage');
    }

    public function rules(): array
    {
        $rules = [];
        foreach (config('settings.flat') as $key => $def) {
            $rules[$key] = match ($def['type']) {
                'bool'  => ['nullable', 'boolean'],
                'int'   => ['nullable', 'integer', 'min:0', 'max:1000000'],
                default => ['nullable', 'string', 'max:190'],
            };
        }

        return $rules;
    }

    public function validated($key = null, $default = null)
    {
        // فقط کلیدهای whitelist — نه هر ورودی دلخواه کاربر
        $data = [];
        foreach (array_keys(config('settings.flat')) as $key) {
            $data[$key] = $this->has($key) ? $this->input($key) : null;
        }

        return $data;
    }
}
