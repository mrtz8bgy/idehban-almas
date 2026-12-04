<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['parent_id', 'title', 'code', 'manager_id', 'is_active'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function jobDescriptions()
    {
        return $this->hasMany(JobDescription::class);
    }

    /** ساخت ساختار درختی از مجموعه واحد‌ها */
    public static function tree(?int $parentId = null)
    {
        return self::query()
            ->where('parent_id', $parentId)
            ->with('children')
            ->get()
            ->map(function (Department $dept) {
                $dept->subtree = self::tree($dept->id);

                return $dept;
            });
    }
}
