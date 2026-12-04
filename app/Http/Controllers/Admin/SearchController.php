<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    /** جست‌وجوی سراسری — فقط بخش‌هایی که کاربر مجوز مشاهده دارد */
    public function index(Request $request): View
    {
        $q = trim(to_en_digits((string) $request->query('q', '')));
        $results = [
            'customers' => collect(),
            'leads'     => collect(),
            'users'     => collect(),
        ];

        if (mb_strlen($q) >= 2) {
            $user = $request->user();

            if ($user->can('crm.customer.view')) {
                $results['customers'] = Customer::query()
                    ->when(! $user->can('crm.customer.view_all'), fn ($qq) => $qq->where('owner_user_id', $user->id))
                    ->where(fn ($w) => $w
                        ->where('display_name', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%"))
                    ->take(10)
                    ->get();
            }

            if ($user->can('crm.lead.view')) {
                $results['leads'] = Lead::query()
                    ->when(! $user->can('crm.lead.view_all'),
                        fn ($qq) => $qq->where(fn ($w) => $w->where('owner_user_id', $user->id)->orWhere('marketer_user_id', $user->id)))
                    ->where(fn ($w) => $w
                        ->where('full_name', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%"))
                    ->take(10)
                    ->get();
            }

            if ($user->can('org.user.view')) {
                $results['users'] = User::query()
                    ->where(fn ($w) => $w
                        ->where('fullname', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%"))
                    ->take(10)
                    ->get();
            }
        }

        return view('admin.search', ['q' => $q, 'results' => $results]);
    }
}
