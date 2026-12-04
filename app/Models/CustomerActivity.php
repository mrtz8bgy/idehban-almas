<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Model;

class CustomerActivity extends Model
{
    protected $fillable = [
        'customer_id', 'user_id', 'type', 'title', 'body', 'outcome',
        'occurred_at', 'next_follow_up_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at'       => 'datetime',
            'next_follow_up_at' => 'datetime',
            'type'              => ActivityType::class,
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
