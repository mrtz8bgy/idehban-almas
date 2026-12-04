<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerActivity;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Order;
use App\Models\Reminder;
use App\Models\Role;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $stats = [];
        $followUps = collect();
        $myReminders = collect();

        /* ---------- CRM (فاز ۲) ---------- */
        if ($user->can('crm.customer.view')) {
            $customerScope = Customer::query()
                ->when(! $user->can('crm.customer.view_all'), fn ($q) => $q->where('owner_user_id', $user->id));
            $stats[] = [
                'title' => 'مشتریان',
                'value' => fa_number((clone $customerScope)->count()),
                'icon'  => 'users',
                'route' => route('admin.customers.index'),
            ];
        }

        if ($user->can('crm.lead.view')) {
            $leadScope = Lead::query()
                ->when(! $user->can('crm.lead.view_all'), fn ($q) => $q->where(fn ($w) => $w->where('owner_user_id', $user->id)->orWhere('marketer_user_id', $user->id)));
            $stats[] = [
                'title' => 'سرنخ‌های فعال',
                'value' => fa_number((clone $leadScope)->whereNull('converted_customer_id')->count()),
                'icon'  => 'target',
                'route' => route('admin.leads.index'),
            ];
            $stats[] = [
                'title' => 'سرنخ‌های جدید این ماه',
                'value' => fa_number((clone $leadScope)->whereMonth('created_at', now()->month)->count()),
                'icon'  => 'plus',
            ];
        }

        /* ---------- هسته (فاز ۱) ---------- */
        if ($user->can('org.user.view')) {
            $stats[] = [
                'title' => 'کاربران فعال',
                'value' => fa_number(User::where('status', 'active')->count()),
                'icon'  => 'shield',
                'route' => route('admin.users.index'),
            ];
        }

        if ($user->can('system.audit.view')) {
            $stats[] = [
                'title' => 'رکوردهای ممیزی امروز',
                'value' => fa_number(AuditLog::whereDate('created_at', today())->count()),
                'icon'  => 'list',
                'route' => route('admin.audit.index'),
            ];
        }

        /* ---------- فروش (فاز ۳) ---------- */
        if ($user->can('sales.order.view')) {
            $orderScope = Order::query()
                ->when(! $user->can('sales.order.view_all'),
                    fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)));

            $stats[] = [
                'title' => 'سفارش‌های فعال',
                'value' => fa_number((clone $orderScope)->whereNotIn('status', ['delivered', 'canceled', 'lost'])->count()),
                'icon'  => 'cart',
                'route' => route('admin.orders.index'),
            ];

            if ($user->can('sales.payment.view')) {
                $paymentScope = Payment::query()
                    ->when(! $user->can('sales.payment.view_all'),
                        fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)));
                $stats[] = [
                    'title' => 'فروش تأییدشده (تومان)',
                    'value' => fa_number((int) round((clone $paymentScope)->where('status', 'confirmed')->sum('amount') / 10)),
                    'icon'  => 'wallet',
                    'route' => route('admin.payments.index'),
                ];
                $stats[] = [
                    'title' => 'پرداخت در انتظار تأیید',
                    'value' => fa_number((clone $paymentScope)->where('status', 'pending')->count()),
                    'icon'  => 'bank',
                    'route' => route('admin.payments.index'),
                ];
            }
        }

        /* ---------- ویجت پیگیری‌های امروز ---------- */
        if ($user->can('crm.customer.view')) {
            $followUps = CustomerActivity::query()
                ->whereBetween('next_follow_up_at', [today()->startOfDay(), today()->endOfDay()])
                ->with('customer:id,code,display_name,owner_user_id')
                ->when(! $user->can('crm.customer.view_all'), fn ($q) => $q->where('user_id', $user->id))
                ->orderBy('next_follow_up_at')
                ->take(6)
                ->get();
        }

        $myReminders = Reminder::query()
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->whereBetween('due_at', [today()->startOfDay(), today()->endOfDay()])
            ->orderBy('due_at')
            ->take(6)
            ->get();

        $recentAudit = $user->can('system.audit.view')
            ? AuditLog::with('user')->latest()->take(6)->get()
            : collect();

        /* ---------- نمودار ۶ ماه اخیر (سفارش و فروش تأییدشده) ---------- */
        $salesChart = collect();
        if ($user->can('sales.order.view')) {
            $orderScope = Order::query()
                ->when(! $user->can('sales.order.view_all'),
                    fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)));
            $orderDates = (clone $orderScope)->where('created_at', '>=', now()->subMonths(5)->startOfMonth())->pluck('created_at');

            $confirmedByMonth = collect();
            if ($user->can('sales.payment.view')) {
                $paymentScope = Payment::query()
                    ->when(! $user->can('sales.payment.view_all'),
                        fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)));
                $confirmedByMonth = (clone $paymentScope)
                    ->where('status', 'confirmed')
                    ->where('paid_at', '>=', now()->subMonths(5)->startOfMonth())
                    ->get(['paid_at', 'amount'])
                    ->groupBy(fn ($p) => $p->paid_at->format('Y-m'))
                    ->map(fn ($g) => (int) round($g->sum('amount') / 10)); // تومان
            }

            for ($i = 5; $i >= 0; $i--) {
                $month = now()->subMonths($i)->startOfMonth();
                $key = $month->format('Y-m');
                $salesChart->push([
                    'label'   => j_date($month, 'n'),
                    'orders'  => $orderDates->filter(fn ($d) => $d->format('Y-m') === $key)->count(),
                    'paid'    => $confirmedByMonth[$key] ?? 0,
                ]);
            }
        }

        /* ---------- آخرین سفارش‌ها ---------- */
        $recentOrders = collect();
        if ($user->can('sales.order.view')) {
            $recentOrders = Order::query()
                ->with(['customer:id,code,display_name,owner_user_id', 'items'])
                ->when(! $user->can('sales.order.view_all'),
                    fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)))
                ->latest()
                ->take(6)
                ->get();
        }

        return view('admin.dashboard', compact(
            'stats', 'recentAudit', 'followUps', 'myReminders', 'salesChart', 'recentOrders'
        ));
    }
}
