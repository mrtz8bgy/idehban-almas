<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    protected $fillable = ['conversation_id', 'role', 'content', 'tool_calls', 'tool_call_id', 'tool_name', 'tool_status', 'error_code'];

    protected function casts(): array
    {
        return ['tool_calls' => 'array'];
    }

    public function conversation()
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }
}
