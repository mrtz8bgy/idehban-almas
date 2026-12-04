<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\Core\AuditService;
use Illuminate\Support\Str;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected AuditService $audit) {}

    public function index(Request $request): View
    {
        $query = Product::query()->with('category')->withCount('orders')->orderBy('sort');

        $q = trim(to_en_digits((string) $request->query('q', '')));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('slug', 'like', "%{$q}%"));
        }

        if ($categoryId = $request->query('category')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->query('published') === '1') {
            $query->where('is_published', true);
        } elseif ($request->query('published') === '0') {
            $query->where('is_published', false);
        }

        return view('admin.products.index', [
            'products'   => $query->paginate(25)->withQueryString(),
            'categories' => ProductCategory::orderBy('sort')->get(),
            'filters'    => ['q' => $q, 'category' => $categoryId, 'published' => $request->query('published')],
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => ProductCategory::orderBy('sort')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);

        $data['code'] = 'PRD-'.Str::upper(Str::random(8));
        $storedImagePath = $image ? $this->storeImage($image) : null;
        if ($storedImagePath) {
            $data['image_path'] = $storedImagePath;
        }

        try {
            $product = DB::transaction(function () use ($data) {
                $product = Product::create($data);
                $this->audit->record('product.created', 'catalog', $product, [], ['name' => $product->name]);

                return $product;
            });
        } catch (Throwable $exception) {
            $this->deleteImage($storedImagePath);
            throw $exception;
        }

        return redirect()->route('admin.products.show', $product)
            ->with('success', "محصول «{$product->name}» ایجاد شد. اکنون تعرفه آن را ثبت کنید.");
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'features', 'plans', 'prices' => fn ($q) => $q->with('plan')->latest()]);

        return view('admin.products.show', [
            'product' => $product,
            'basePrice' => $product->currentPrice(),
            'planPrices' => collect($product->activePlans)->map(fn ($p) => (object) [
                'plan' => $p, 'price' => $product->currentPrice($p->id),
            ]),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product'    => $product,
            'categories' => ProductCategory::orderBy('sort')->get(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['image'], $data['remove_image']);

        $oldImagePath = $product->image_path;
        $storedImagePath = $image ? $this->storeImage($image) : null;
        if ($storedImagePath) {
            $data['image_path'] = $storedImagePath;
        } elseif ($removeImage) {
            $data['image_path'] = null;
        }

        try {
            DB::transaction(function () use ($product, $data) {
                $original = $product->getOriginal();
                $product->update($data);

                [$old, $new] = AuditService::diff($product, $original);
                if ($old !== []) {
                    $this->audit->record('product.updated', 'catalog', $product, $old, $new);
                }
            });
        } catch (Throwable $exception) {
            $this->deleteImage($storedImagePath);
            throw $exception;
        }

        if ($oldImagePath !== $product->fresh()->image_path) {
            $this->deleteImage($oldImagePath);
        }

        return redirect()->route('admin.products.show', $product)->with('success', 'محصول به‌روزرسانی شد.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orders()->exists()) {
            return back()->with('error', 'این محصول در سفارش‌ها استفاده شده و حذف قابل انجام نیست؛ می‌توانید آن را از فروش خارج کنید.');
        }

        $name = $product->name;
        $imagePath = $product->image_path;
        $product->delete();
        $this->audit->record('product.deleted', 'catalog', $product, ['name' => $name], []);
        $this->deleteImage($imagePath);

        return redirect()->route('admin.products.index')->with('success', 'محصول حذف شد.');
    }

    /** انتشار/لغو انتشار در سایت عمومی */
    public function togglePublish(Product $product): RedirectResponse
    {
        $from = $product->is_published;
        $product->update(['is_published' => ! $from]);

        $this->audit->record('product.status_changed', 'catalog', $product,
            ['is_published' => $from ? 1 : 0], ['is_published' => $from ? 0 : 1]);

        return back()->with('success', ! $from ? 'محصول در سایت عمومی منتشر شد.' : 'محصول از سایت عمومی حذف شد.');
    }

    public function storeFeature(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
        ], ['title.required' => 'عنوان امکان الزامی است.']);

        $product->features()->create(['title' => $data['title'], 'sort' => (int) $product->features()->max('sort') + 1]);
        $this->audit->record('product.feature_added', 'catalog', $product, [], ['title' => $data['title']]);

        return back()->with('success', 'امکان جدید افزوده شد.');
    }

    public function destroyFeature(Product $product, $feature): RedirectResponse
    {
        $feature = $product->features()->findOrFail($feature);
        $title = $feature->title;
        $feature->delete();
        $this->audit->record('product.feature_removed', 'catalog', $product, ['title' => $title], []);

        return back()->with('success', 'امکان حذف شد.');
    }

    protected function storeImage(UploadedFile $image): string
    {
        $path = $image->storePublicly('products', 'public');
        if (! $path) {
            throw new RuntimeException('ذخیره تصویر محصول انجام نشد.');
        }

        return 'storage/'.$path;
    }

    protected function deleteImage(?string $imagePath): void
    {
        if ($imagePath && str_starts_with($imagePath, 'storage/products/')) {
            $disk = Storage::disk('public');
            $path = substr($imagePath, strlen('storage/'));
            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new RuntimeException('حذف تصویر محصول انجام نشد.');
            }
        }
    }
}
