<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wallet;

class WalletPolicy
{
    public function view(User $user, Wallet $wallet): bool
    {
        if (! $user->can('wallet.wallet.view')) {
            return false;
        }

        return $user->can('wallet.wallet.view_all') || $wallet->user_id === $user->id;
    }
}
