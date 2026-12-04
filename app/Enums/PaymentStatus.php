<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار تأیید',
            self::Confirmed => 'تأییدشده',
            self::Rejected => 'رد‌شده',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warn',
            self::Confirmed => 'ok',
            self::Rejected => 'dgr',
        };
    }
}
