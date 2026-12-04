<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Contract;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Sales\PaymentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected PaymentService $payments) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Payment::query()->with(['customer', 'order', 'contract', 'confirmer'])->latest();

        if (! $user->can('sales.payment.view_all')) {
            $query->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id));
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhere('reference_number', 'like', "%{$q}%")
                ->orWhereHas('customer', fn ($c) => $c
                    ->where('display_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $counts = Payment::query()
            ->when(! $user->can('sales.payment.view_all'),
                fn ($qq) => $qq->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.payments.index', [
            'payments' => $query->paginate(25)->withQueryString(),
            'statuses' => PaymentStatus::cases(),
            'counts'   => $counts,
            'filters'  => ['q' => $q, 'status' => $status],
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        $ordersQuery = Order::query()->with('customer')->orderByDesc('created_at');
        $contractsQuery = Contract::query()->with('customer')->orderByDesc('created_at');
        if (! $user->can('sales.order.view_all')) {
            $ordersQuery->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id));
        }
        if (! $user->can('sales.contract.view_all')) {
            $contractsQuery->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id));
        }

        $contractId = $request->query('contract');

        return view('admin.payments.create', [
            'orders'     => $ordersQuery->limit(200)->get(),
            'contracts'  => $contractsQuery->limit(200)->get(),
            'preselectContract' => $contractId,
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        try {
            $payment = $this->payments->register($request->validated(), $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('admin.payments.index')
            ->with('success', "پرداخت {$payment->code} ثبت شد و در انتظار تأیید مدیر مالی است.");
    }

    public function show(Request $request, Payment $payment): View
    {
        $this->authorize('view', $payment);
        $payment->load(['customer', 'order.items', 'contract', 'confirmer', 'creator', 'installment']);

        return view('admin.payments.show', ['payment' => $payment]);
    }

    public function confirm(Request $request, Payment $payment): RedirectResponse
    {
        try {
            $this->payments->confirm($payment, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "پرداخت {$payment->code} تأیید شد؛ وضعیت سفارش مرتبط به‌روزرسانی گردید.");
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        try {
            $this->payments->reject($payment, $data['note'] ?? null, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'رد پرداخت ثبت شد.');
    }
}
