<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'کم',
            self::Medium => 'متوسط',
            self::High => 'زیاد',
            self::Critical => 'بحرانی',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Low => 'mut',
            self::Medium => 'new',
            self::High => 'warn',
            self::Critical => 'dgr',
        };
    }

    /** همه مقدارهای مجاز برای اعتبارسنجی */
    public static function values(): array
    {
        return array_map(fn ($c) => $c->value, self::cases());
    }
}
