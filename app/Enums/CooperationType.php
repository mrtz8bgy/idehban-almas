<?php

namespace App\Enums;

enum CooperationType: string
{
    case None = 'none';
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Contractor = 'contractor';

    public function label(): string
    {
        return match ($this) {
            self::None => 'غیرکارمند (مشتری/بازاریاب)',
            self::FullTime => 'تمام‌وقت',
            self::PartTime => 'پاره‌وقت',
            self::Contractor => 'پیمانی',
        };
    }
}
