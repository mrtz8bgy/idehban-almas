<?php

namespace App\Policies;

use App\Models\Commission;
use App\Models\User;

class CommissionPolicy
{
    public function view(User $user, Commission $commission): bool
    {
        if (! $user->can('commission.calculation.view')) {
            return false;
        }

        if ($user->can('commission.calculation.view_all') || $user->can('mlm.attribution.override')) {
            return true;
        }

        return $commission->marketer->user_id === $user->id;
    }

    public function approve(User $user): bool
    {
        return $user->can('commission.calculation.approve');
    }
}
