<?php

namespace App\Models\Ai;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AiUsageLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'provider_id', 'model_id', 'model_name', 'purpose', 'user_id', 'chatbot_session_id', 'conversation_id',
        'input_tokens', 'output_tokens', 'total_tokens', 'estimated_cost', 'currency', 'rate_id',
        'status', 'error_code', 'latency_ms', 'trace_id',
    ];

    protected function casts(): array
    {
        return ['estimated_cost' => 'decimal:8', 'created_at' => 'datetime'];
    }

    public function provider()
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
