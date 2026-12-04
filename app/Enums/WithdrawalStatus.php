<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Pending = 'pending';       // در انتظار بررسی
    case Approved = 'approved';     // تأییدشده — وجه از کیف پول مسدود شد
    case Processing = 'processing'; // در حال واریز
    case Paid = 'paid';             // پرداخت‌شده — تسویه بانکی انجام شد
    case Rejected = 'rejected';     // ردشده
    case Canceled = 'canceled';     // لغو توسط درخواست‌دهنده

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار بررسی',
            self::Approved => 'تأییدشده',
            self::Processing => 'در حال واریز',
            self::Paid => 'پرداخت‌شده',
            self::Rejected => 'ردشده',
            self::Canceled => 'لغوشده',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warn',
            self::Approved => 'gld',
            self::Processing => 'new',
            self::Paid => 'ok',
            self::Rejected => 'dgr',
            self::Canceled => 'dgr',
        };
    }

    /** گذارهای مجاز ماشین وضعیت برداشت */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Rejected, self::Canceled],
            self::Approved => [self::Processing, self::Paid],
            self::Processing => [self::Paid],
            self::Paid, self::Rejected, self::Canceled => [],
        };
    }
}
