<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadStatus extends Model
{
    protected $fillable = ['title', 'slug', 'sort', 'is_won', 'is_lost', 'color'];

    public function leads()
    {
        return $this->hasMany(Lead::class, 'status_id');
    }

    public function isFinal(): bool
    {
        return $this->is_won || $this->is_lost;
    }
}
