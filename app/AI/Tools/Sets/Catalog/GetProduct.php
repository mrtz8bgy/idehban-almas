<?php

namespace App\AI\Tools\Sets\Catalog;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Product;

class GetProduct extends ToolDefinition
{
    public string $name = 'get_product';
    public string $title = 'جزئیات محصول';
    public string $description = 'جزئیات کامل یک محصول: توضیحات، امکانات، پلن‌ها، قیمت فعال هر پلن، زمان اجرا و شرایط پشتیبانی.';
    public string $group = 'catalog';
    public string|array $permission = ['ai.mcp.access', 'catalog.product.view'];

    public function properties(): array
    {
        return [
            'id'   => ['type' => 'integer', 'description' => 'شناسه محصول'],
            'code' => ['type' => 'string', 'description' => 'کد محصول (به‌جای شناسه)'],
        ];
    }

    public function rules(): array
    {
        return ['id' => ['nullable', 'integer', 'required_without:code'], 'code' => ['nullable', 'string', 'max:30']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $p = Product::with(['category', 'features', 'plans'])
            ->when(isset($args['id']), fn ($q) => $q->whereKey($args['id']), fn ($q) => $q->where('code', $args['code']))
            ->firstOrFail();

        return [
            'id'          => $p->id,
            'code'        => $p->code,
            'name'        => $p->name,
            'slug'        => $p->slug,
            'category'    => $p->category?->title,
            'summary'     => $p->summary,
            'description' => $p->description,
            'execution_time_note' => $p->execution_time_note,
            'support_terms'       => $p->support_terms,
            'published'   => (bool) $p->is_published,
            'features'    => $p->features->pluck('title')->all(),
            'base_price'  => self::money($p->currentPrice()?->amount),
            'plans'       => $p->plans->map(fn ($plan) => [
                'id' => $plan->id, 'title' => $plan->title, 'active' => (bool) $plan->is_active,
                'active_price' => self::money($p->currentPrice($plan->id)?->amount),
            ])->all(),
            'admin_url'   => route('admin.products.show', $p),
            'public_url'  => $p->is_published && $p->slug ? route('public.products.show', $p->slug) : null,
            'updated_at'  => self::date($p->updated_at),
        ];
    }
}
