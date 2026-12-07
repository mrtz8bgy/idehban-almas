<?php

namespace App\AI\Tools\Sets\Catalog;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** ایجاد محصول — همیشه به‌صورت «منتشرنشده» (پیش‌نویس)؛ انتشار ابزار جداگانه و نیازمند تأیید است */
class CreateProduct extends ToolDefinition
{
    public string $name = 'create_product';
    public string $title = 'ایجاد محصول (پیش‌نویس)';
    public string $description = 'ایجاد محصول/خدمت جدید به‌صورت پیش‌نویس منتشرنشده. قیمت با ابزار update_pricing و انتشار با set_product_published (نیازمند تأیید) انجام می‌شود.';
    public string $group = 'catalog';
    public string|array $permission = ['ai.mcp.access', 'catalog.product.create'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return [
            'name'        => ['type' => 'string', 'maxLength' => 190, 'description' => 'نام محصول'],
            'slug'        => ['type' => 'string', 'maxLength' => 190, 'description' => 'نامک لاتین (a-z, 0-9, -) — اختیاری'],
            'category_id' => ['type' => 'integer', 'description' => 'شناسه دسته'],
            'summary'     => ['type' => 'string', 'maxLength' => 500],
            'description' => ['type' => 'string', 'maxLength' => 10000],
            'execution_time_note' => ['type' => 'string', 'maxLength' => 190],
            'support_terms'       => ['type' => 'string', 'maxLength' => 190],
        ];
    }

    public function required(): array
    {
        return ['name'];
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:190'],
            'slug'        => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9\-]+$/', Rule::unique('products', 'slug')],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'summary'     => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'execution_time_note' => ['nullable', 'string', 'max:190'],
            'support_terms'       => ['nullable', 'string', 'max:190'],
        ];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $product = DB::transaction(function () use ($args) {
            // ستون slug در دیتابیس اجباری و یکتا است؛ اگر داده نشد، نامک یکتا ساخته می‌شود
            $args['slug'] = ($args['slug'] ?? null) ?: self::uniqueSlug((string) $args['name']);
            $product = Product::create($args + [
                'code'         => 'PRD-'.Str::upper(Str::random(8)),
                'is_published' => false,
                'sort'         => (int) Product::max('sort') + 1,
            ]);
            audit('product.created', 'catalog', $product, [], ['name' => $product->name, 'via' => 'ai']);

            return $product;
        });

        return ['message' => "محصول «{$product->name}» به‌صورت پیش‌نویس ایجاد شد.", 'id' => $product->id, 'code' => $product->code, 'admin_url' => route('admin.products.show', $product)];
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 80, '');
        if ($base === '' || ! preg_match('/^[a-z0-9\-]+$/', $base)) {
            $base = 'product';
        }
        do {
            $slug = $base.'-'.Str::lower(Str::random(5));
        } while (Product::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
