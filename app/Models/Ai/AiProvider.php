<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Provider هوش مصنوعی — کلید API با cast «encrypted» (APP_KEY) رمزنگاری می‌شود
 * و در $hidden است تا هرگز در toArray/JSON ظاهر نشود.
 */
class AiProvider extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'driver', 'base_url', 'api_key', 'organization', 'is_active', 'is_default',
        'settings', 'last_tested_at', 'last_test_status', 'last_test_message', 'created_by',
    ];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'api_key'        => 'encrypted',
            'settings'       => 'array',
            'is_active'      => 'boolean',
            'is_default'     => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    public function models()
    {
        return $this->hasMany(AiModel::class, 'provider_id');
    }

    public function hasKey(): bool
    {
        return filled($this->api_key);
    }

    /** نمایش امن کلید: فقط ۴ کاراکتر آخر */
    public function maskedKey(): string
    {
        $key = (string) $this->api_key;

        return $key === '' ? '—' : '••••••••'.substr($key, -4);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings ?? [], $key, $default);
    }
}
