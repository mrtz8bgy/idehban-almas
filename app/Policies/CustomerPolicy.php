<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    /** مشاهده: مجاز عمومی + محدوده افقی (مالک یا view_all) */
    public function view(User $user, Customer $customer): bool
    {
        if (! $user->can('crm.customer.view')) {
            return false;
        }

        return $user->can('crm.customer.view_all') || $customer->owner_user_id === $user->id;
    }

    public function update(User $user, Customer $customer): bool
    {
        if (! $user->can('crm.customer.edit')) {
            return false;
        }

        return $user->can('crm.customer.view_all') || $customer->owner_user_id === $user->id;
    }

    public function delete(User $user, Customer $customer): bool
    {
        if (! $user->can('crm.customer.delete')) {
            return false;
        }

        return $user->can('crm.customer.view_all') || $customer->owner_user_id === $user->id;
    }

    /** انتقال مالکیت — فقط دارای مجوز crm.customer.transfer */
    public function transfer(User $user): bool
    {
        return $user->can('crm.customer.transfer');
    }
}
