<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateQuotationRequest;
use App\Models\Order;
use App\Models\Quotation;
use App\Services\Sales\QuotationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuotationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected QuotationService $quotations) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Quotation::query()->with(['order.customer'])->latest();

        if (! $user->can('sales.quotation.view_all')) {
            $query->whereHas('order.customer', fn ($w) => $w->where('owner_user_id', $user->id));
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where('code', 'like', "%{$q}%")
                ->orWhereHas('order.customer', fn ($c) => $c->where('display_name', 'like', "%{$q}%"));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return view('admin.quotations.index', [
            'quotations' => $query->paginate(25)->withQueryString(),
            'statuses'   => QuotationStatus::cases(),
            'filters'    => ['q' => $q, 'status' => $status],
        ]);
    }

    public function store(CreateQuotationRequest $request): RedirectResponse
    {
        $order = Order::findOrFail($request->validated('order_id'));
        $this->authorize('update', $order);

        $quotation = $this->quotations->create($order, $request->validated('note'), (int) $request->validated('valid_days'), $request->user());

        return redirect()->route('admin.quotations.show', $quotation)
            ->with('success', "پیش‌فاکتور {$quotation->code} (نسخه {$quotation->version}) صادر شد.");
    }

    public function show(Request $request, Quotation $quotation): View
    {
        $this->authorize('view', $quotation);
        $quotation->load(['order.items', 'order.customer', 'creator']);

        return view('admin.quotations.show', ['quotation' => $quotation]);
    }

    public function send(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('send', $quotation);

        try {
            $this->quotations->send($quotation, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "پیش‌فاکتور {$quotation->code} ارسال‌شده علامت خورد و وضعیت سفارش به‌روزرسانی شد.");
    }

    public function accept(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('send', $quotation);

        try {
            $this->quotations->accept($quotation, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'پیش‌فاکتور پذیرفته شد؛ اکنون می‌توانید قرارداد را ایجاد کنید.');
    }

    public function reject(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('send', $quotation);

        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        try {
            $this->quotations->reject($quotation, $data['note'] ?? null, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'رد پیش‌فاکتور ثبت شد.');
    }
}
