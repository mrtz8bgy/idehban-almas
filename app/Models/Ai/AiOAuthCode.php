<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class AiOAuthCode extends Model
{
    protected $table = 'ai_oauth_codes';

    protected $fillable = [
        'code_hash', 'connection_id', 'user_id', 'redirect_uri', 'code_challenge', 'code_challenge_method',
        'scopes', 'resource', 'expires_at', 'used_at',
    ];

    protected function casts(): array
    {
        return ['scopes' => 'array', 'expires_at' => 'datetime', 'used_at' => 'datetime'];
    }

    public function connection()
    {
        return $this->belongsTo(AiConnection::class, 'connection_id');
    }
}
