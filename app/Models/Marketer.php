<?php

namespace App\Models;

use App\Enums\MarketerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Marketer extends Model
{
    protected $fillable = [
        'user_id', 'parent_marketer_id', 'code', 'status', 'bank_info', 'approved_at', 'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'status'      => MarketerStatus::class,
            'approved_at' => 'datetime',
            'joined_at'   => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function parent()
    {
        return $this->belongsTo(Marketer::class, 'parent_marketer_id');
    }

    public function children()
    {
        return $this->hasMany(Marketer::class, 'parent_marketer_id');
    }

    public function attributions()
    {
        return $this->hasMany(Attribution::class);
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }

    /** تولید کد معرف یکتا — ALM-XXXXXX */
    public static function generateCode(): string
    {
        do {
            $code = 'ALM-'.Str::upper(Str::random(6));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    /** تعداد اعضای مستقیم شبکه */
    public function directCount(): int
    {
        return $this->children()->count();
    }

    /** مجموع کل زیرمجموعه‌ها (شامل خود) */
    public function teamCount(): int
    {
        $count = 1;
        foreach ($this->children as $child) {
            $count += $child->teamCount();
        }

        return $count;
    }
}
