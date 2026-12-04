<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| وظایف زمان‌بندی‌شده — اجرای محلی: php artisan schedule:work
|--------------------------------------------------------------------------
*/

// اعلان یادآورهای سررسیدشده — هر ساعت
Schedule::command('crm:send-reminder-notifications')->hourly();

// منقضی‌کردن پیش‌فاکتورهای گذشته از تاریخ اعتبار — روزانه
Schedule::command('sales:expire-quotations')->daily();

// اقساط overdue — روزانه
Schedule::command('sales:mark-overdue-installments')->daily();

// آزادسازی پورسانت‌های معلق از دوره نگه‌داشت — روزانه
Schedule::command('commission:release-holds')->daily();

// هشدار و تأخیر SLA تیکت‌ها — هر ۱۵ دقیقه (docs/02 §جدول زمان‌بندی)
Schedule::command('support:check-sla')->everyFifteenMinutes();

// پشتیبان‌گیری کامل دیتابیس و فایل‌ها — روزانه ساعت ۲ بامداد + نگهداری ۱۴ نسخه (فاز ۸)
Schedule::command('backup:run --keep=14')->dailyAt('02:00');
