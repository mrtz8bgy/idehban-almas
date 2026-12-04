<?php

namespace App\Console\Commands;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use Illuminate\Console\Command;

class ExpireQuotations extends Command
{
    protected $signature = 'sales:expire-quotations';
    protected $description = 'منقضی‌کردن پیش‌فاکتورهای ارسال‌شده‌ای که تاریخ اعتبارشان گذشته است';

    public function handle(): int
    {
        $count = Quotation::query()
            ->where('status', QuotationStatus::Sent->value)
            ->whereNotNull('valid_until')
            ->where('valid_until', '<', now())
            ->update(['status' => QuotationStatus::Expired->value]);

        $this->info("{$count} پیش‌فاکتور منقضی شد.");

        return self::SUCCESS;
    }
}
