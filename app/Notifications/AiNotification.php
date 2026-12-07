<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** اعلان‌های ماژول هوش مصنوعی (هشدار سقف مصرف، درخواست تأیید، ارجاع چت‌بات و …) */
class AiNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $title,
        protected string $body,
        protected ?string $url = null,
        protected string $type = 'info',
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'type' => $this->type];
    }
}
