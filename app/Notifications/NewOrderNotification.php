<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    use Queueable;

    public function __construct(protected Order $order) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'سفارش جدید '.$this->order->code,
            'body'  => 'سفارش «'.$this->order->items()->first()?->product_name.'» به مبلغ '.money_fa($this->order->final_amount).' ثبت شد. در انتظار بررسی کارشناسی.',
            'order_code' => $this->order->code,
        ];
    }
}
