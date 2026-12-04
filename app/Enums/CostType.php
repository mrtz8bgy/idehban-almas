<?php

namespace App\Enums;

enum CostType: string
{
    /** هزینه مستقیمِ پروژه/قرارداد — ورودی «سود قابل تقسیم» پورسانت */
    case Direct = 'direct';
    /** هزینه عمومی/سربار */
    case Overhead = 'overhead';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'مستقیم',
            self::Overhead => 'عمومی',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Direct => 'gld',
            self::Overhead => 'mut',
        };
    }
}
