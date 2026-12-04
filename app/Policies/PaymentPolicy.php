<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        if (! $user->can('sales.payment.view')) {
            return false;
        }

        if ($user->can('sales.payment.view_all')) {
            return true;
        }

        return $payment->customer->owner_user_id === $user->id;
    }

    /** تأیید پرداخت = مدیر مالی (sales.payment.confirm) */
    public function confirm(User $user): bool
    {
        return $user->can('sales.payment.confirm');
    }

    public function reject(User $user): bool
    {
        return $user->can('sales.payment.reject');
    }
}
