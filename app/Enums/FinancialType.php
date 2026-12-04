<?php

namespace App\Enums;

enum FinancialType: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'درآمد',
            self::Expense => 'هزینه',
        };
    }

    /** رنگ نشان در UI (کلاس bdg2) */
    public function color(): string
    {
        return match ($this) {
            self::Income => 'ok',
            self::Expense => 'dgr',
        };
    }

    public function opposite(): self
    {
        return $this === self::Income ? self::Expense : self::Income;
    }
}
