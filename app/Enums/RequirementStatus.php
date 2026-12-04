<?php

namespace App\Enums;

enum RequirementStatus: string
{
    case Submitted = 'submitted';
    case Reviewing = 'reviewing';
    case Analyzed = 'analyzed';
    case Estimated = 'estimated';
    case CustomerApproved = 'customer_approved';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Testing = 'testing';
    case Delivered = 'delivered';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'ثبت‌شده',
            self::Reviewing => 'در بررسی',
            self::Analyzed => 'تحلیل‌شده',
            self::Estimated => 'برآورد‌شده',
            self::CustomerApproved => 'تأیید مشتری',
            self::Assigned => 'تخصیص‌یافته',
            self::InProgress => 'در حال اجرا',
            self::Testing => 'در تست',
            self::Delivered => 'تحویل‌شده',
            self::Rejected => 'رد‌شده',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'gld',
            self::Reviewing, self::Analyzed => 'warn',
            self::Estimated, self::CustomerApproved => 'new',
            self::Assigned, self::InProgress, self::Testing => 'new',
            self::Delivered => 'ok',
            self::Rejected => 'dgr',
        };
    }

    /** ماشین وضعیت — ثبت→بررسی→تحلیل→تخمین→تأیید مشتری→تخصیص→اجرا→تست→تحویل؛ رد فقط پیش از تأیید مشتری */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::Reviewing, self::Rejected],
            self::Reviewing => [self::Analyzed, self::Rejected],
            self::Analyzed => [self::Estimated, self::Rejected],
            self::Estimated => [self::CustomerApproved, self::Rejected],
            self::CustomerApproved => [self::Assigned],
            self::Assigned => [self::InProgress],
            self::InProgress => [self::Testing],
            self::Testing => [self::Delivered],
            self::Delivered, self::Rejected => [],
        };
    }
}
