<?php

namespace App\Console\Commands;

use App\Services\Mlm\CommissionEngine;
use Illuminate\Console\Command;

class ReleaseCommissionHolds extends Command
{
    protected $signature = 'commission:release-holds';
    protected $description = 'آزادسازی پورسانت‌های معلق پس از پایان دوره نگه‌داشت';

    public function handle(CommissionEngine $engine): int
    {
        $count = $engine->releaseHolds();
        $this->info("{$count} پورسانت از دوره نگه‌داشت آزاد شد (تأییدشده).");

        return self::SUCCESS;
    }
}
