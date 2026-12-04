<?php

namespace App\Console\Commands;

use App\Models\PaymentInstallment;
use App\Models\User;
use App\Notifications\InstallmentOverdueNotification;
use Illuminate\Console\Command;

/*
| فاز ۷ — معیار پذیرش ۳: اقساط overdue توسط Scheduler علامت می‌خورد
| و به مدیر مالی اعلان می‌رود (بدون تکرار — یک اعلان برای هر قسط).
*/
class MarkOverdueInstallments extends Command
{
    protected $signature = 'sales:mark-overdue-installments';
    protected $description = 'علامت‌گذاری اقساط پرداخت‌نشده‌ای که موعدشان گذشته است + اعلان به مدیر مالی';

    public function handle(): int
    {
        $installments = PaymentInstallment::query()
            ->whereIn('status', ['unpaid'])
            ->whereDate('due_date', '<', today())
            ->get();

        foreach ($installments as $installment) {
            $installment->update(['status' => 'overdue']);

            $notified = \Illuminate\Notifications\DatabaseNotification::query()
                ->where('data->installment_id', $installment->id)
                ->where('type', InstallmentOverdueNotification::class)
                ->exists();
            if ($notified) {
                continue;
            }

            $recipients = User::whereHas('roles', fn ($q) => $q->where('name', 'finance-manager'))
                ->where('status', 'active')->get();
            foreach ($recipients as $user) {
                $user->notify(new InstallmentOverdueNotification($installment));
            }
        }

        $this->info($installments->count().' قسط overdue علامت‌گذاری شد.');

        return self::SUCCESS;
    }
}
