<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionStatus;
use App\Http\Controllers\Controller;
use App\Models\Attribution;
use App\Models\Commission;
use App\Models\Order;
use App\Models\ReferralVisit;
use App\Services\Mlm\CommissionEngine;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected CommissionEngine $engine) {}

    /** فهرست پورسانت‌ها — مدیر بازاریابی/مالی همه؛ بازاریاب فقط خودش */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Commission::query()->with(['marketer.user', 'order:id,code', 'customer:id,code,display_name', 'rule', 'payment:id,code', 'approver']);

        // بازاریاب بدون مجوز view_all فقط خودش
        $myMarketer = \App\Models\Marketer::where('user_id', $user->id)->first();
        if (! $user->can('commission.calculation.view_all') && $myMarketer && ! $user->can('mlm.attribution.override')) {
            $query->where('marketer_id', $myMarketer->id);
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhereHas('marketer.user', fn ($u) => $u->where('fullname', 'like', "%{$q}%"))
                ->orWhereHas('marketer', fn ($m) => $m->where('code', 'like', "%{$q}%")));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $counts = Commission::query()
            ->when(! $user->can('commission.calculation.view_all') && $myMarketer && ! $user->can('mlm.attribution.override'),
                fn ($qq) => $qq->where('marketer_id', $myMarketer->id))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.commissions.index', [
            'commissions' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'statuses'    => CommissionStatus::cases(),
            'counts'      => $counts,
            'filters'     => ['q' => $q, 'status' => $status],
        ]);
    }

    /** نمایش رکورد پورسانت */
    public function show(Request $request, Commission $commission): View
    {
        $this->authorize('view', $commission);
        $commission->load(['marketer.user', 'order.items', 'customer', 'rule', 'payment', 'approver']);

        return view('admin.commissions.show', ['commission' => $commission]);
    }

    /** تأیید مالی یک رکورد → قابل پرداخت + واریز کیف پول */
    public function approve(Request $request, Commission $commission): RedirectResponse
    {
        try {
            $this->engine->approve($commission, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "پورسانت {$commission->code} تأیید شد و مبلغ به کیف پول بازاریاب واریز گردید.");
    }

    /** تأیید گروهی همه پورسانت‌های تأییدشده */
    public function approveAll(Request $request): RedirectResponse
    {
        $pending = Commission::where('status', CommissionStatus::Approved->value)->get();
        $done = 0;
        foreach ($pending as $commission) {
            try {
                $this->engine->approve($commission, $request->user());
                $done++;
            } catch (\Throwable) {
                continue;
            }
        }

        return back()->with('success', to_fa($done).' پورسانت تأیید و به کیف پول‌ها واریز شد.');
    }

    /** فهرست انتساب‌ها + اصلاح دستی */
    public function attributions(Request $request): View
    {
        $user = $request->user();
        $query = Attribution::query()->with(['order.customer:id,code,display_name', 'marketer.user', 'creator']);

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->whereHas('order', fn ($w) => $w->where('code', 'like', "%{$q}%")
                ->orWhere('ref_code', 'like', "%{$q}%"));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('admin.attributions.index', [
            'attributions' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'filters'      => ['q' => $q, 'status' => $status],
        ]);
    }

    /** اصلاح دستی انتساب یک سفارش (override) */
    public function attributeOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_id'    => ['required', 'integer', 'exists:orders,id'],
            'marketer_id' => ['required', 'integer', 'exists:marketers,id'],
        ]);

        $order = Order::findOrFail($data['order_id']);
        $marketer = \App\Models\Marketer::findOrFail($data['marketer_id']);

        $attribution = $this->engine->getAttributionService()->manualAttribute($order, $marketer, $request->user());

        return back()->with('success', "سفارش {$order->code} به بازاریاب {$marketer->code} منتسب شد و در ممیزی ثبت گردید.");
    }

    /** بازدیدهای لینک معرف */
    public function visits(Request $request): View
    {
        $query = ReferralVisit::query()->with('marketer.user:id,fullname')->orderByDesc('visited_at');

        if ($code = trim((string) $request->query('code'))) {
            $query->where('code', 'like', strtoupper($code).'%');
        }

        return view('admin.visits.index', [
            'visits' => $query->paginate(40)->withQueryString(),
            'filters' => ['code' => $request->query('code')],
        ]);
    }
}
