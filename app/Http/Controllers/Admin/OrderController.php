<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Sales\OrderService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected OrderService $orders) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Order::query()->with(['customer', 'items'])->orderByDesc('created_at');

        if (! $user->can('sales.order.view_all')) {
            $query->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id));
        }

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhere('ref_code', 'like', "%{$q}%")
                ->orWhereHas('customer', fn ($c) => $c
                    ->where('display_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($source = $request->query('source')) {
            $query->where('source', $source);
        }

        $counts = Order::query()
            ->when(! $user->can('sales.order.view_all'),
                fn ($qq) => $qq->whereHas('customer', fn ($w) => $w->where('owner_user_id', $user->id)))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.orders.index', [
            'orders'  => $query->paginate(25)->withQueryString(),
            'statuses' => OrderStatus::cases(),
            'counts'  => $counts,
            'filters' => ['q' => $q, 'status' => $status, 'source' => $source],
        ]);
    }

    public function create(Request $request): View
    {
        $customers = Customer::query()->orderBy('display_name')->get(['id', 'code', 'display_name', 'mobile']);
        $products = Product::with('activePlans')->orderBy('name')->get();

        // پیش‌انتخاب مشتری از URL (مثلاً از پرونده مشتری)
        $customerId = $request->query('customer');

        return view('admin.orders.create', [
            'customers'   => $customers,
            'products'    => $products,
            'plansByProduct' => $products->mapWithKeys(fn ($p) => [
                $p->id => $p->activePlans->map(fn ($pl) => ['id' => $pl->id, 'title' => $pl->title])->values(),
            ]),
            'preselectCustomer' => $customerId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'product_id'  => ['nullable', 'integer', 'exists:products,id'],
            'plan_id'     => ['nullable', 'integer'],
            'note'        => ['nullable', 'string', 'max:2000'],
        ], [
            'customer_id.required' => 'انتخاب مشتری الزامی است.',
            'customer_id.exists'   => 'مشتری انتخابی معتبر نیست.',
        ]);

        $customer = Customer::findOrFail($data['customer_id']);
        $planId = $data['plan_id'] ?? null;
        if ($planId && $data['product_id'] && ! Product::find($data['product_id'])->plans()->whereKey($planId)->exists()) {
            return back()->withInput()->with('error', 'پلن انتخابی متعلق به محصول انتخابی نیست.');
        }

        $order = $this->orders->createManual($customer, $data['product_id'] ?? null, $planId, $data['note'] ?? null, $request->user());

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "سفارش {$order->code} ثبت شد.");
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['customer', 'items', 'histories.user', 'quotations', 'payments.confirmer']);

        return view('admin.orders.show', [
            'order'    => $order,
            'products' => Product::with('activePlans')->orderBy('name')->get(),
            'nextStatuses' => collect($order->status->allowedTransitions()),
        ]);
    }

    public function changeStatus(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $data = $request->validate([
            'status' => ['required'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $to = OrderStatus::from($data['status']);
        $this->orders->changeStatus($order, $to, $data['reason'] ?? null, $request->user());

        return back()->with('success', 'وضعیت سفارش به «'.$to->label().'» تغییر کرد.');
    }

    public function addItem(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $data = $request->validate([
            'product_id'  => ['required', 'integer', 'exists:products,id'],
            'plan_id'     => ['nullable', 'integer'],
            'quantity'    => ['required', 'integer', 'min:1', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ], ['product_id.required' => 'انتخاب محصول الزامی است.']);

        $product = Product::findOrFail($data['product_id']);
        $planId = $data['plan_id'] ?? null;
        if ($planId && ! $product->plans()->whereKey($planId)->exists()) {
            return back()->with('error', 'پلن انتخابی متعلق به این محصول نیست.');
        }

        try {
            $this->orders->addItem($order, $product, $planId, (int) $data['quantity'], $data['description'] ?? null, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'قلم جدید با تعرفه فعال سرور افزوده شد.');
    }

    public function removeItem(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        $this->authorize('update', $order);
        abort_unless($item->order_id === $order->id, 404);

        try {
            $this->orders->removeItem($item, $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'قلم حذف شد و مبالغ بازمحاسبه شدند.');
    }

    public function applyDiscount(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $data = $request->validate([
            'discount_amount' => ['required', 'numeric', 'min:0'],
        ], [
            'discount_amount.required' => 'مبلغ تخفیف الزامی است.',
            'discount_amount.min'      => 'تخفیف نمی‌تواند منفی باشد.',
        ]);

        try {
            $this->orders->applyDiscount($order, toman_to_rial($data['discount_amount']), $request->user());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'تخفیف اعمال شد و در ممیزی ثبت گردید.');
    }
}
