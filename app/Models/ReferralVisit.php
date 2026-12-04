<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralVisit extends Model
{
    public $timestamps = false;

    protected $fillable = ['marketer_id', 'code', 'ip_hash', 'user_agent', 'visited_at'];

    protected function casts(): array
    {
        return ['visited_at' => 'datetime'];
    }

    public function marketer()
    {
        return $this->belongsTo(Marketer::class);
    }
}
