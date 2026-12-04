<?php

namespace App\Enums;

enum ReminderStatus: string
{
    case Pending = 'pending';
    case Done = 'done';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار',
            self::Done => 'انجام‌شده',
            self::Canceled => 'لغوشده',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warn',
            self::Done => 'ok',
            self::Canceled => 'dgr',
        };
    }
}
