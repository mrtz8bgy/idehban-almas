<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Planning = 'planning';
    case InProgress = 'in_progress';
    case Qa = 'qa';
    case Delivered = 'delivered';
    case Closed = 'closed';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Planning => 'برنامه‌ریزی',
            self::InProgress => 'در حال اجرا',
            self::Qa => 'کنترل کیفیت',
            self::Delivered => 'تحویل‌شده',
            self::Closed => 'بسته‌شده',
            self::Suspended => 'معلق',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Planning => 'warn',
            self::InProgress => 'new',
            self::Qa => 'gld',
            self::Delivered => 'ok',
            self::Closed => 'mut',
            self::Suspended => 'dgr',
        };
    }

    /** ماشین وضعیت — docs/05 §۸: planning → in_progress → qa → delivered → closed؛ شاخه suspended */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Planning => [self::InProgress, self::Suspended],
            self::InProgress => [self::Qa, self::Suspended],
            self::Qa => [self::Delivered, self::InProgress, self::Suspended],
            self::Delivered => [self::Closed],
            self::Suspended => [self::InProgress],
            self::Closed => [],
        };
    }
}
