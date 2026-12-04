<?php

namespace App\Policies;

use App\Models\Contract;
use App\Models\User;

class ContractPolicy
{
    public function view(User $user, Contract $contract): bool
    {
        if (! $user->can('sales.contract.view')) {
            return false;
        }

        if ($user->can('sales.contract.view_all')) {
            return true;
        }

        return $contract->customer->owner_user_id === $user->id;
    }

    public function update(User $user, Contract $contract): bool
    {
        if (! $user->can('sales.contract.edit')) {
            return false;
        }

        return $user->can('sales.contract.view_all') || $contract->customer->owner_user_id === $user->id;
    }

    public function delete(User $user, Contract $contract): bool
    {
        if (! $user->can('sales.contract.delete')) {
            return false;
        }

        return $user->can('sales.contract.view_all') || $contract->customer->owner_user_id === $user->id;
    }
}
