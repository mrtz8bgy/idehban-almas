<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $fillable = ['name', 'title', 'module', 'action', 'sort'];

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    public function rolesCount(): int
    {
        return $this->roles()->count();
    }
}
