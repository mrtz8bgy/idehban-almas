<?php

namespace App\AI\Tools\Sets\Crm;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;

/** قواعد مالکیت CRM — منطبق با CustomerPolicy و LeadPolicy */
final class Scopes
{
    public static function customers(User $u)
    {
        return Customer::query()->when(! $u->can('crm.customer.view_all'), fn ($q) => $q->where('owner_user_id', $u->id));
    }

    public static function leads(User $u)
    {
        return Lead::query()->when(! $u->can('crm.lead.view_all'),
            fn ($q) => $q->where(fn ($w) => $w->where('owner_user_id', $u->id)->orWhere('marketer_user_id', $u->id)));
    }
}
