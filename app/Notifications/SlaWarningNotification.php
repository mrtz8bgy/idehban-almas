<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** هشدار SLA — نزدیک بودن به ۷۵٪ مهلت حل تیکت */
class SlaWarningNotification extends Notification
{
    use Queueable;

    public function __construct(protected Ticket $ticket) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'هشدار SLA',
            'body'  => "تیکت {$this->ticket->code} ({$this->ticket->subject}) به ۷۵٪ مهلت حل رسیده است.",
            'url'   => route('admin.tickets.show', $this->ticket),
            'type'  => 'warning',
        ];
    }
}
