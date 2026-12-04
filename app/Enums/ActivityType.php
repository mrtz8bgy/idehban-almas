<?php

namespace App\Enums;

enum ActivityType: string
{
    case Call = 'call';
    case Meeting = 'meeting';
    case Sms = 'sms';
    case Email = 'email';
    case Note = 'note';

    public function label(): string
    {
        return match ($this) {
            self::Call => 'تماس تلفنی',
            self::Meeting => 'جلسه/مذاکره',
            self::Sms => 'پیامک',
            self::Email => 'ایمیل',
            self::Note => 'یادداشت/گزارش',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
