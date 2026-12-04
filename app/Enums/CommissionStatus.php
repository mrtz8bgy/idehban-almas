<?php

namespace App\Enums;

enum CommissionStatus: string
{
    case Pending = 'pending';     // معلق — در دوره نگه‌داشت
    case Approved = 'approved';   // تأییدشده — نگه‌داشت منقضی
    case Payable = 'payable';     // قابل پرداخت — واریز به کیف پول
    case Paid = 'paid';           // پرداخت‌شده — تسویه بانکی
    case Returned = 'returned';   // برگشتی — لغو/استرداد سفارش

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'معلق (دوره نگه‌داشت)',
            self::Approved => 'تأییدشده',
            self::Payable => 'قابل پرداخت',
            self::Paid => 'پرداخت‌شده',
            self::Returned => 'برگشتی',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warn',
            self::Approved => 'new',
            self::Payable => 'gld',
            self::Paid => 'ok',
            self::Returned => 'dgr',
        };
    }
}
