<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadHistory extends Model
{
    protected $fillable = [
        'lead_id', 'user_id', 'from_status_id', 'to_status_id', 'body', 'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fromStatus()
    {
        return $this->belongsTo(LeadStatus::class, 'from_status_id');
    }

    public function toStatus()
    {
        return $this->belongsTo(LeadStatus::class, 'to_status_id');
    }
}
