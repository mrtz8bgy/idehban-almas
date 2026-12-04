<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePriceRequest;
use App\Http\Requests\UpdatePriceRequest;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Services\Core\AuditService;
use App\Services\Sales\CatalogService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class PriceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected CatalogService $catalog,
        protected AuditService $audit,
    ) {}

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

    public function create(Request $request): View
    {
        $products = Product::with('activePlans')->orderBy('name')->get();

        return view('admin.prices.create', [
            'products' => $products,
            'selectedProductId' => $request->query('product'),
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
        $image = $data['image'] ?? null;
        unset($data['image']);
        $data['amount'] = toman_to_rial($data['amount']); // ورودی تومان → ذخیره ریال
        $storedImagePath = $image ? $this->storeImage($image) : null;
        if ($storedImagePath) {
            $data['image_path'] = $storedImagePath;
        }

        try {
            $price = $this->catalog->createPrice($product, $data, $request->user());
        } catch (Throwable $exception) {
            $this->deleteImage($storedImagePath);
            throw $exception;
        }

        $msg = $price->is_active
            ? 'تعرفه جدید فعال شد و تعرفه قبلی همان دامنه بسته شد.'
            : 'تعرفه جدید ثبت شد و پس از تأیید مدیر فعال می‌گردد.';

        return redirect()->route('admin.prices.index')->with('success', $msg);
    }

    public function edit(ProductPrice $price): View
    {
        $price->load(['product', 'plan']);

        return view('admin.prices.edit', ['price' => $price]);
    }

    public function update(UpdatePriceRequest $request, ProductPrice $price): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['image'], $data['remove_image']);

        $oldImagePath = $price->image_path;
        $storedImagePath = $image ? $this->storeImage($image) : null;
        if ($storedImagePath) {
            $data['image_path'] = $storedImagePath;
        } elseif ($removeImage) {
            $data['image_path'] = null;
        }
        $data['amount'] = toman_to_rial($data['amount']);

        try {
            DB::transaction(function () use ($price, $data) {
                $original = $price->getOriginal();
                $price->update($data);

                [$old, $new] = AuditService::diff($price, $original);
                if ($old !== []) {
                    $this->audit->record('price.updated', 'catalog', $price, $old, $new);
                }
            });
        } catch (Throwable $exception) {
            $this->deleteImage($storedImagePath);
            throw $exception;
        }

        if ($oldImagePath !== $price->fresh()->image_path) {
            $this->deleteImage($oldImagePath);
        }

        return redirect()->route('admin.prices.index')->with('success', 'تعرفه به‌روزرسانی شد.');
    }

    public function destroy(ProductPrice $price): RedirectResponse
    {
        $imagePath = $price->image_path;
        DB::transaction(function () use ($price) {
            $this->audit->record('price.deleted', 'catalog', $price, [
                'product_id' => $price->product_id,
                'plan_id' => $price->plan_id,
                'amount' => $price->amount,
            ]);
            $price->delete();
        });
        $this->deleteImage($imagePath);

        return redirect()->route('admin.prices.index')->with('success', 'تعرفه حذف شد.');
    }

    public function approve(Request $request, ProductPrice $price): RedirectResponse
    {
        $this->catalog->approvePrice($price, $request->user());

        return back()->with('success', 'تعرفه فعال شد.');
    }

    protected function storeImage(UploadedFile $image): string
    {
        $path = $image->storePublicly('prices', 'public');
        if (! $path) {
            throw new RuntimeException('ذخیره تصویر تعرفه انجام نشد.');
        }

        return 'storage/'.$path;
    }

    protected function deleteImage(?string $imagePath): void
    {
        if ($imagePath && str_starts_with($imagePath, 'storage/prices/')) {
            $disk = Storage::disk('public');
            $path = substr($imagePath, strlen('storage/'));
            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('حذف تصویر تعرفه انجام نشد.');
            }
        }
    }
}
