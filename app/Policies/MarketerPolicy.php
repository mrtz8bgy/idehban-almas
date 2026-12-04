<?php

namespace App\Policies;

use App\Models\Marketer;
use App\Models\User;

class MarketerPolicy
{
    /** مدیریت شبکه (ایجاد بازاریاب) */
    public function manage(User $user): bool
    {
        return $user->can('mlm.network.manage');
    }

    public function approve(User $user): bool
    {
        return $user->can('mlm.marketer.approve');
    }

    public function deactivate(User $user): bool
    {
        return $user->can('mlm.marketer.deactivate');
    }

    /** مشاهده پروفایل: مدیر شبکه یا خود بازاریاب */
    public function view(User $user, Marketer $marketer): bool
    {
        if (! $user->can('mlm.marketer.view')) {
            return false;
        }

        return $user->can('mlm.attribution.override') || $marketer->user_id === $user->id
            || $user->can('mlm.network.manage');
    }
}
