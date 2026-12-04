<?php

namespace App\Notifications;

use App\Models\PaymentInstallment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** فاز ۷ — قسط سررسیدشده (overdue) — به مدیر مالی اطلاع داده می‌شود */
class InstallmentOverdueNotification extends Notification
{
    use Queueable;

    public function __construct(protected PaymentInstallment $installment) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'قسط سررسیدشده',
            'body'  => "قسط شماره {$this->installment->number} قرارداد با مبلغ ".money_fa($this->installment->amount).' سررسیدشده است.',
            'url'   => route('admin.contracts.show', $this->installment->contract_id),
            'type'  => 'danger',
            'installment_id' => $this->installment->id,
        ];
    }
}
