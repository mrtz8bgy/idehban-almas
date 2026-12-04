<?php

namespace App\Console\Commands;

use App\Enums\ReminderStatus;
use App\Models\Reminder;
use Illuminate\Console\Command;

class SendReminderNotifications extends Command
{
    protected $signature = 'crm:send-reminder-notifications';
    protected $description = 'ارسال اعلان درون‌برنامه‌ای یادآورهای سررسید‌شده به کاربر مربوط';

    public function handle(): int
    {
        $reminders = Reminder::query()
            ->where('status', ReminderStatus::Pending->value)
            ->whereNull('notified_at')
            ->where('due_at', '<=', now()->endOfDay())
            ->with('user')
            ->get();

        $sent = 0;
        foreach ($reminders as $reminder) {
            $reminder->user?->notify(
                new \App\Notifications\ReminderDueNotification($reminder)
            );
            $reminder->forceFill(['notified_at' => now()])->saveQuietly();
            $sent++;
        }

        $this->info("{$sent} یادآور اعلان شد.");

        return self::SUCCESS;
    }
}
