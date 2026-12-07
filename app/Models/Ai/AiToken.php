<?php

namespace App\Models\Ai;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AiToken extends Model
{
    protected $fillable = [
        'connection_id', 'user_id', 'type', 'token_hash', 'scopes', 'resource', 'parent_id',
        'expires_at', 'revoked_at', 'last_used_at', 'ip',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'scopes'       => 'array',
            'expires_at'   => 'datetime',
            'revoked_at'   => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public function connection()
    {
        return $this->belongsTo(AiConnection::class, 'connection_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
