<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadSource extends Model
{
    protected $fillable = ['title', 'is_active', 'sort'];

    public function leads()
    {
        return $this->hasMany(Lead::class);
    }
}
