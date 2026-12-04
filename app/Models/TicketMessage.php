<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'ticket_id', 'sender_id', 'sender_role', 'body', 'is_private', 'attachment_path', 'attachment_name',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'is_private' => 'boolean',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
