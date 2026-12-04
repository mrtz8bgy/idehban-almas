<?php

namespace App\Enums;

enum CustomerType: string
{
    case Individual = 'individual';
    case Legal = 'legal';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'شخص حقیقی',
            self::Legal => 'شخص حقوقی',
        };
    }
}
