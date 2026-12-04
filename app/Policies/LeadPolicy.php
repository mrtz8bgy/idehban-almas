<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function view(User $user, Lead $lead): bool
    {
        if (! $user->can('crm.lead.view')) {
            return false;
        }

        return $user->can('crm.lead.view_all')
            || $lead->owner_user_id === $user->id
            || $lead->marketer_user_id === $user->id;
    }

    public function update(User $user, Lead $lead): bool
    {
        if (! $user->can('crm.lead.edit')) {
            return false;
        }

        return $user->can('crm.lead.view_all') || $lead->owner_user_id === $user->id;
    }

    public function convert(User $user, Lead $lead): bool
    {
        if (! $user->can('crm.lead.convert')) {
            return false;
        }

        return $user->can('crm.lead.view_all') || $lead->owner_user_id === $user->id;
    }

    public function delete(User $user, Lead $lead): bool
    {
        if (! $user->can('crm.lead.delete')) {
            return false;
        }

        return $user->can('crm.lead.view_all') || $lead->owner_user_id === $user->id;
    }
}
