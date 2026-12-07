<?php

namespace App\AI\Tools\Sets\Catalog;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Product;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;

class UpdateProduct extends ToolDefinition
{
    public string $name = 'update_product';
    public string $title = 'ویرایش اطلاعات محصول';
    public string $description = 'ویرایش متن‌های محصول (نام، خلاصه، توضیحات، زمان اجرا، شرایط پشتیبانی). قیمت و وضعیت انتشار با این ابزار تغییر نمی‌کنند.';
    public string $group = 'catalog';
    public string|array $permission = ['ai.mcp.access', 'catalog.product.edit'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return [
            'id'          => ['type' => 'integer', 'description' => 'شناسه محصول'],
            'name'        => ['type' => 'string', 'maxLength' => 190],
            'summary'     => ['type' => 'string', 'maxLength' => 500],
            'description' => ['type' => 'string', 'maxLength' => 10000],
            'execution_time_note' => ['type' => 'string', 'maxLength' => 190],
            'support_terms'       => ['type' => 'string', 'maxLength' => 190],
        ];
    }

    public function required(): array
    {
        return ['id'];
    }

    public function rules(): array
    {
        return [
            'id'          => ['required', 'integer', 'exists:products,id'],
            'name'        => ['sometimes', 'required', 'string', 'max:190'],
            'summary'     => ['sometimes', 'nullable', 'string', 'max:500'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'execution_time_note' => ['sometimes', 'nullable', 'string', 'max:190'],
            'support_terms'       => ['sometimes', 'nullable', 'string', 'max:190'],
        ];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $product = Product::findOrFail($args['id']);
        $data = collect($args)->except('id')->all();
        if ($data === []) {
            return ['message' => 'هیچ فیلدی برای تغییر ارسال نشد.'];
        }

        DB::transaction(function () use ($product, $data) {
            $original = $product->getOriginal();
            $product->update($data);
            [$old, $new] = AuditService::diff($product, $original);
            if ($old !== []) {
                audit('product.updated', 'catalog', $product, $old, $new + ['via' => 'ai']);
            }
        });

        return ['message' => "محصول «{$product->name}» به‌روزرسانی شد.", 'id' => $product->id, 'changed' => array_keys($data)];
    }
}
