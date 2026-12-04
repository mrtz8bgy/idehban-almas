<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionRule extends Model
{
    protected $fillable = [
        'title', 'level', 'rate', 'valid_from', 'valid_to', 'is_active', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'rate'       => 'float',
            'valid_from' => 'datetime',
            'valid_to'   => 'datetime',
        ];
    }

    /** فعال‌ترین قاعده برای یک سطح در زمان جاری */
    public static function activeFor(int $level): ?self
    {
        return self::query()
            ->where('level', $level)
            ->where('is_active', true)
            ->where('valid_from', '<=', now())
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>', now()))
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->first();
    }
}
