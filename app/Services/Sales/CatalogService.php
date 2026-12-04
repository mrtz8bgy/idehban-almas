<?php

namespace App\Services\Sales;

use App\Models\Product;
use App\Models\ProductPrice;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * مدیریت تعرفه نسخه‌دار — تعرفه قبلی هرگز حذف نمی‌شود؛
 * تعرفه جدید قبلی را با valid_to می‌بندد و غیرفعال می‌کند.
 * فعال‌سازی تعرفه نیاز به مجوز catalog.price.approve دارد.
 */
class CatalogService
{
    public function __construct(protected AuditService $audit) {}

    public function createPrice(Product $product, array $data, $actor): ProductPrice
    {
        return DB::transaction(function () use ($product, $data, $actor) {
            $canApprove = $actor->can('catalog.price.approve');

            // بستن تعرفه فعال قبلی همان دامنه (محصول یا پلن)
            ProductPrice::where('product_id', $product->id)
                ->where('is_active', true)
                ->where(fn ($q) => $q
                    ->when(isset($data['plan_id']), fn ($qq) => $qq->where('plan_id', $data['plan_id']))
                    ->when(! isset($data['plan_id']), fn ($qq) => $qq->whereNull('plan_id')))
                ->update(['is_active' => false, 'valid_to' => now()]);

            $price = ProductPrice::create([
                'product_id'  => $product->id,
                'plan_id'     => $data['plan_id'] ?? null,
                'amount'      => $data['amount'],
                'valid_from'  => $data['valid_from'] ?? now(),
                'valid_to'    => null,
                'is_active'   => $canApprove,
                'approved_by' => $canApprove ? $actor->id : null,
                'note'        => $data['note'] ?? null,
                'image_path'  => $data['image_path'] ?? null,
            ]);

            $this->audit->record('price.created', 'catalog', $price, [], [
                'product'   => $product->name,
                'plan_id'   => $price->plan_id,
                'amount'    => $price->amount,
                'activated' => $price->is_active,
            ]);

            return $price;
        });
    }

    public function approvePrice(ProductPrice $price, $actor): ProductPrice
    {
        if ($price->is_active) {
            throw ValidationException::withMessages(['price' => 'این تعرفه قبلاً فعال است.']);
        }

        $price->update(['is_active' => true, 'approved_by' => $actor->id]);
        $this->audit->record('price.approved', 'catalog', $price, ['is_active' => false], ['is_active' => true, 'approved_by' => $actor->fullname]);

        return $price;
    }
}
