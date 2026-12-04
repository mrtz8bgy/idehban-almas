<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicOrderRequest;
use App\Models\Product;
use App\Services\Sales\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicOrderController extends Controller
{
    public function __construct(protected OrderService $orders) {}

    /** فرم ثبت سفارش — کد معرف: query > نشست > کوکی (پنجره ۳۰ روزه) */
    public function show(Request $request, string $productSlug): View
    {
        $product = Product::published()->where('slug', $productSlug)->with('activePlans')->firstOrFail();

        $ref = app(\App\Services\Mlm\AttributionService::class)->captureRef($request);

        $plans = $product->activePlans->map(fn ($plan) => (object) [
            'plan'   => $plan,
            'amount' => $product->currentPrice($plan->id)?->amount,
        ]);

        return view('public.order.form', [
            'product'   => $product,
            'plans'     => $plans,
            'basePrice' => $product->currentPrice(),
            'ref'       => $ref,
        ]);
    }

    public function store(PublicOrderRequest $request, string $productSlug): RedirectResponse
    {
        $product = Product::published()->where('slug', $productSlug)->firstOrFail();

        $planId = $request->validated('plan_id');
        if ($planId !== null) {
            $exists = $product->activePlans()->where('id', $planId)->exists();
            if (! $exists) {
                return back()->withErrors(['plan_id' => 'پلن انتخابی معتبر نیست.']);
            }
        }

        // کد معرف مؤثر از کوکی/نشست — اولویت با کد ارسالی فرم
        $payload = $request->validated();
        $resolved = app(\App\Services\Mlm\AttributionService::class)->captureRef($request, $payload['ref'] ?? null);
        $payload['ref'] = $resolved;

        try {
            $order = $this->orders->createFromPublicSite($payload, $product, $planId !== null ? (int) $planId : null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('public.order.success', ['code' => $order->code])
            ->with('success', 'سفارش شما با موفقیت ثبت شد.');
    }

    public function success(string $code): View
    {
        $order = \App\Models\Order::where('code', $code)
            ->with(['items', 'customer'])
            ->firstOrFail();

        return view('public.order.success', ['order' => $order]);
    }
}
