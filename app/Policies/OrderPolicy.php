<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** محدوده افقی: مالک پرونده مشتری یا مشتری اختصاصی یا view_all */
    public function view(User $user, Order $order): bool
    {
        if (! $user->can('sales.order.view')) {
            return false;
        }

        if ($user->can('sales.order.view_all')) {
            return true;
        }

        return $order->customer->owner_user_id === $user->id;
    }

    public function update(User $user, Order $order): bool
    {
        if (! $user->can('sales.order.edit')) {
            return false;
        }

        return $user->can('sales.order.view_all') || $order->customer->owner_user_id === $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        if (! $user->can('sales.order.cancel')) {
            return false;
        }

        return $user->can('sales.order.view_all') || $order->customer->owner_user_id === $user->id;
    }
}
