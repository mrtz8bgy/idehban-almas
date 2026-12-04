<?php

namespace App\Enums;

enum QuotationStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::Sent => 'ارسال‌شده',
            self::Accepted => 'پذیرفته‌شده',
            self::Rejected => 'رد‌شده',
            self::Expired => 'منقضی',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gld',
            self::Sent => 'new',
            self::Accepted => 'ok',
            self::Rejected, self::Expired => 'dgr',
        };
    }
}
