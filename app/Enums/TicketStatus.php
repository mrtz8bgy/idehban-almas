<?php

namespace App\Enums;

enum TicketStatus: string
{
    case New = 'new';
    case PendingReview = 'pending_review';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case WaitingCustomer = 'waiting_customer';
    case WaitingTech = 'waiting_tech';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جدید',
            self::PendingReview => 'در انتظار بررسی',
            self::Assigned => 'تخصیص‌یافته',
            self::InProgress => 'در حال انجام',
            self::WaitingCustomer => 'منتظر مشتری',
            self::WaitingTech => 'منتظر واحد فنی',
            self::Resolved => 'حل‌شده',
            self::Closed => 'بسته‌شده',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'gld',
            self::PendingReview => 'warn',
            self::Assigned => 'new',
            self::InProgress => 'new',
            self::WaitingCustomer, self::WaitingTech => 'warn',
            self::Resolved => 'ok',
            self::Closed => 'mut',
        };
    }

    /** ماشین وضعیت — گذارهای مجاز (docs/05 §۶) */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::PendingReview],
            self::PendingReview => [self::Assigned, self::InProgress, self::WaitingCustomer, self::WaitingTech, self::Resolved, self::Closed],
            self::Assigned => [self::InProgress, self::WaitingCustomer, self::WaitingTech, self::Resolved, self::Closed],
            self::InProgress => [self::WaitingCustomer, self::WaitingTech, self::Resolved, self::Closed],
            self::WaitingCustomer => [self::InProgress, self::Resolved, self::Closed],
            self::WaitingTech => [self::InProgress, self::Resolved, self::Closed],
            self::Resolved => [self::Closed],
            self::Closed => [],
        };
    }
}
