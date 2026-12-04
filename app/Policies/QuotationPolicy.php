<?php

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;

class QuotationPolicy
{
    public function view(User $user, Quotation $quotation): bool
    {
        if (! $user->can('sales.quotation.view')) {
            return false;
        }

        if ($user->can('sales.quotation.view_all')) {
            return true;
        }

        return $quotation->order->customer->owner_user_id === $user->id;
    }

    public function send(User $user): bool
    {
        return $user->can('sales.quotation.send');
    }
}
