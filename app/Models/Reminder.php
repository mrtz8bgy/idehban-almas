<?php

namespace App\Models;

use App\Enums\ReminderStatus;
use Illuminate\Database\Eloquent\Model;

class Reminder extends Model
{
    protected $fillable = [
        'user_id', 'title', 'body', 'remindable_type', 'remindable_id',
        'due_at', 'status', 'done_at', 'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'due_at'     => 'datetime',
            'done_at'    => 'datetime',
            'notified_at'=> 'datetime',
            'status'     => ReminderStatus::class,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function remindable()
    {
        return $this->morphTo();
    }
}
