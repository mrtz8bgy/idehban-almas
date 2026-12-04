<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case UnderReview = 'under_review';
    case PriceApproved = 'price_approved';
    case QuotationSent = 'quotation_sent';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case ContractSigned = 'contract_signed';
    case InProject = 'in_project';
    case Delivered = 'delivered';
    case Canceled = 'canceled';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::UnderReview => 'در بررسی کارشناسی',
            self::PriceApproved => 'قیمت تأیید شد',
            self::QuotationSent => 'پیش‌فاکتور ارسال شد',
            self::PartiallyPaid => 'پرداخت جزئی',
            self::Paid => 'پرداخت کامل',
            self::ContractSigned => 'قرارداد امضا شد',
            self::InProject => 'در حال اجرا',
            self::Delivered => 'تحویل‌شده',
            self::Canceled => 'لغوشده',
            self::Lost => 'ازدست‌رفته',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gld',
            self::UnderReview => 'new',
            self::PriceApproved => 'gld',
            self::QuotationSent => 'new',
            self::PartiallyPaid => 'warn',
            self::Paid => 'ok',
            self::ContractSigned => 'gld',
            self::InProject => 'new',
            self::Delivered => 'ok',
            self::Canceled => 'dgr',
            self::Lost => 'dgr',
        };
    }

    /** گذارهای مجاز ماشین وضعیت (سند ۰۵) */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::UnderReview, self::Canceled],
            self::UnderReview => [self::PriceApproved, self::QuotationSent, self::PartiallyPaid, self::Paid, self::Lost, self::Canceled],
            self::PriceApproved => [self::QuotationSent, self::PartiallyPaid, self::Paid, self::Lost, self::Canceled],
            self::QuotationSent => [self::PartiallyPaid, self::Paid, self::Lost, self::Canceled],
            self::PartiallyPaid => [self::Paid, self::Lost, self::Canceled],
            self::Paid => [self::ContractSigned, self::Canceled],
            self::ContractSigned => [self::InProject, self::Canceled],
            self::InProject => [self::Delivered],
            self::Delivered, self::Canceled, self::Lost => [],
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Canceled, self::Lost], true);
    }

    /** وضعیت‌هایی که پس از تأیید پرداخت قابل به‌روزرسانی‌اند */
    public static function payableFrom(): array
    {
        return [self::UnderReview, self::PriceApproved, self::QuotationSent, self::PartiallyPaid];
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
