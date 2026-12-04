<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePriceRequest;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Services\Sales\CatalogService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PriceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected CatalogService $catalog) {}

    public function index(Request $request): View
    {
        $query = ProductPrice::query()
            ->with(['product', 'plan', 'approver'])
            ->orderByDesc('created_at');

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->whereHas('product', fn ($w) => $w->where('name', 'like', "%{$q}%"));
        }

        if ($productId = $request->query('product')) {
            $query->where('product_id', $productId);
        }

        if ($request->query('active') === '1') {
            $query->where('is_active', true)->whereNull('valid_to');
        }

        return view('admin.prices.index', [
            'prices'   => $query->paginate(25)->withQueryString(),
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'filters'  => ['q' => $q, 'product' => $productId, 'active' => $request->query('active')],
        ]);
    }

    public function create(): View
    {
        $products = Product::with('activePlans')->orderBy('name')->get();

        return view('admin.prices.create', [
            'products' => $products,
            'plansByProduct' => $products->mapWithKeys(fn ($p) => [
                $p->id => $p->activePlans->map(fn ($pl) => ['id' => $pl->id, 'title' => $pl->title])->values(),
            ]),
        ]);
    }

    public function store(StorePriceRequest $request): RedirectResponse
    {
        $product = Product::findOrFail($request->validated('product_id'));
        $planId = $request->validated('plan_id');

        if ($planId && ! $product->plans()->whereKey($planId)->exists()) {
            return back()->withInput()->with('error', 'پلن انتخابی متعلق به این محصول نیست.');
        }

        $data = $request->validated();
        $data['amount'] = toman_to_rial($data['amount']); // ورودی تومان → ذخیره ریال

        $price = $this->catalog->createPrice($product, $data, $request->user());

        $msg = $price->is_active
            ? 'تعرفه جدید فعال شد و تعرفه قبلی همان دامنه بسته شد.'
            : 'تعرفه جدید ثبت شد و پس از تأیید مدیر فعال می‌گردد.';

        return redirect()->route('admin.prices.index')->with('success', $msg);
    }

    public function approve(Request $request, ProductPrice $price): RedirectResponse
    {
        $this->catalog->approvePrice($price, $request->user());

        return back()->with('success', 'تعرفه فعال شد.');
    }
}
