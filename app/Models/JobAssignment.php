<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobAssignment extends Model
{
    protected $fillable = [
        'job_description_id', 'user_id', 'supervisor_id', 'started_at', 'ended_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'ended_at'   => 'date',
        ];
    }

    public function description()
    {
        return $this->belongsTo(JobDescription::class, 'job_description_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }
}
