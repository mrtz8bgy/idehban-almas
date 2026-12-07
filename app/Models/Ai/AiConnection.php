<?php

namespace App\Models\Ai;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * اتصال خارجی (کلاینت OAuth) — مثل ChatGPT. Secret فقط به‌صورت hash ذخیره می‌شود.
 */
class AiConnection extends Model
{
    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_PENDING = 'pending';
    public const STATUS_DISABLED = 'disabled';

    protected $fillable = [
        'name', 'description', 'client_id', 'client_secret_hash', 'registration_type', 'redirect_uris',
        'client_metadata', 'status', 'access_level', 'allowed_tools', 'rate_limit_per_minute', 'expires_at',
        'registered_resource', 'allowed_user_id', 'created_by', 'last_used_at', 'secret_rotated_at',
    ];

    protected $hidden = ['client_secret_hash'];

    protected function casts(): array
    {
        return [
            'redirect_uris'     => 'array',
            'client_metadata'   => 'array',
            'allowed_tools'     => 'array',
            'expires_at'        => 'datetime',
            'last_used_at'      => 'datetime',
            'secret_rotated_at' => 'datetime',
        ];
    }

    public function tokens()
    {
        return $this->hasMany(AiToken::class, 'connection_id');
    }

    public function executions()
    {
        return $this->hasMany(AiToolExecution::class, 'connection_id');
    }

    public function allowedUser()
    {
        return $this->belongsTo(User::class, 'allowed_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isConfidential(): bool
    {
        return $this->client_secret_hash !== null;
    }

    public function isUsable(): bool
    {
        return $this->status === self::STATUS_ACTIVE && ! $this->isExpired();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function allowsWrite(): bool
    {
        return $this->access_level === 'read_write';
    }

    /** آیا ابزار در Scope این اتصال است؟ (null = همه ابزارهای مجاز سطح دسترسی) */
    public function allowsTool(string $name): bool
    {
        return $this->allowed_tools === null || in_array($name, $this->allowed_tools, true);
    }

    public function hasRedirectUri(string $uri): bool
    {
        return in_array($uri, $this->redirect_uris ?? [], true);
    }

    public function revokeAllTokens(): int
    {
        return $this->tokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    public function statusLabel(): string
    {
        if ($this->isExpired()) {
            return 'منقضی‌شده';
        }

        return match ($this->status) {
            self::STATUS_ACTIVE   => 'فعال',
            self::STATUS_PENDING  => 'در انتظار تأیید مدیر',
            self::STATUS_DISABLED => 'غیرفعال',
            default               => $this->status,
        };
    }
}
