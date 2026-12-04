<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Blocked = 'blocked';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'انجام‌نشده',
            self::InProgress => 'در حال انجام',
            self::Review => 'در بازبینی',
            self::Blocked => 'متوقف (مانع)',
            self::Done => 'انجام‌شده',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Todo => 'mut',
            self::InProgress => 'new',
            self::Review => 'gld',
            self::Blocked => 'dgr',
            self::Done => 'ok',
        };
    }

    /** ماشین وضعیت — docs/05 §۸: todo → in_progress → review → done؛ شاخه blocked با ثبت مانع */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Todo => [self::InProgress],
            self::InProgress => [self::Review, self::Blocked],
            self::Review => [self::Done, self::InProgress],
            self::Blocked => [self::InProgress],
            self::Done => [],
        };
    }
}
