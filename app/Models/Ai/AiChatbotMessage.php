<?php

namespace App\Models\Ai;

use Illuminate\Database\Eloquent\Model;

class AiChatbotMessage extends Model
{
    protected $fillable = ['session_id', 'role', 'content', 'sources', 'flagged', 'error_code'];

    protected function casts(): array
    {
        return ['sources' => 'array', 'flagged' => 'boolean'];
    }

    public function session()
    {
        return $this->belongsTo(AiChatbotSession::class, 'session_id');
    }
}
