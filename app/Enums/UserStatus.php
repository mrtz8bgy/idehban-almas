<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',
            self::Inactive => 'غیرفعال',
            self::Blocked => 'مسدود',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'ok',
            self::Inactive => 'warn',
            self::Blocked => 'dgr',
        };
    }
}
