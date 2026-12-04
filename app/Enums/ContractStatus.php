<?php

namespace App\Enums;

enum ContractStatus: string
{
    case Draft = 'draft';
    case AwaitingSignature = 'awaiting_signature';
    case Active = 'active';
    case Completed = 'completed';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::AwaitingSignature => 'در انتظار امضا',
            self::Active => 'فعال',
            self::Completed => 'خاتمه‌یافته (تحویل)',
            self::Terminated => 'فسخ‌شده',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gld',
            self::AwaitingSignature => 'warn',
            self::Active => 'ok',
            self::Completed => 'gld',
            self::Terminated => 'dgr',
        };
    }
}
