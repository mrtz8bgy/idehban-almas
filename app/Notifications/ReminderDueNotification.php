<?php

namespace App\Notifications;

use App\Models\Reminder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReminderDueNotification extends Notification
{
    use Queueable;

    public function __construct(protected Reminder $reminder) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'یادآور: '.$this->reminder->title,
            'body'  => $this->reminder->body ?: 'زمان این یادآور رسیده است.',
            'due_at' => $this->reminder->due_at?->toDateTimeString(),
            'remindable_type' => $this->reminder->remindable_type,
            'remindable_id' => $this->reminder->remindable_id,
        ];
    }
}
