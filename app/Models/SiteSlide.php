<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * اسلاید اسلایدر صفحه اصلی سایت — مدیریت از پنل ادمین.
 */
class SiteSlide extends Model
{
    protected $fillable = ['title', 'image_path', 'sort', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort'      => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort')->orderBy('id');
    }
}
