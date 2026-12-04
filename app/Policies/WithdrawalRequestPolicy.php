<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WithdrawalRequest;

class WithdrawalRequestPolicy
{
    public function view(User $user, WithdrawalRequest $request): bool
    {
        if (! $user->can('withdrawal.request.view')) {
            return false;
        }

        return $user->can('withdrawal.request.view_all') || $request->user_id === $user->id;
    }

    public function approve(User $user): bool
    {
        return $user->can('withdrawal.request.approve');
    }

    public function reject(User $user): bool
    {
        return $user->can('withdrawal.request.reject');
    }

    public function pay(User $user): bool
    {
        return $user->can('withdrawal.request.pay');
    }
}
