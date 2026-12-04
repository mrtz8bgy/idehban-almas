<?php

namespace App\Console\Commands;

use App\Services\Support\TicketService;
use Illuminate\Console\Command;

class CheckSupportSla extends Command
{
    protected $signature = 'support:check-sla';
    protected $description = 'هشدار ۷۵٪ مهلت و علامت‌گذاری تیکت‌های تأخیردار SLA';

    public function handle(TicketService $service): int
    {
        $result = $service->checkSla();
        $this->info("SLA: {$result['warned']} هشدار جدید، {$result['breached']} نقض ثبت‌شده.");

        return self::SUCCESS;
    }
}
