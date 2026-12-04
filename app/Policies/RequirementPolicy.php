<?php

namespace App\Policies;

use App\Models\Requirement;
use App\Models\User;

class RequirementPolicy
{
    public function view(User $user, Requirement $requirement): bool
    {
        if (! $user->can('requirement.requirement.view')) {
            return false;
        }

        return $user->can('requirement.requirement.view_all') || $requirement->customer?->user_id === $user->id;
    }

    public function edit(User $user): bool
    {
        return $user->can('requirement.requirement.edit');
    }

    public function estimate(User $user): bool
    {
        return $user->can('requirement.requirement.estimate');
    }

    public function approve(User $user): bool
    {
        return $user->can('requirement.requirement.approve');
    }
}
