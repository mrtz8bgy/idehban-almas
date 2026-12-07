<?php

namespace App\AI\Tools\Sets\Catalog;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Product;

class ListProducts extends ToolDefinition
{
    public string $name = 'list_products';
    public string $title = 'فهرست محصولات و خدمات';
    public string $description = 'فهرست محصولات/خدمات با وضعیت انتشار، دسته و کمترین قیمت فعال (ریال و تومان). قابل فیلتر بر اساس متن و وضعیت انتشار.';
    public string $group = 'catalog';
    public string|array $permission = ['ai.mcp.access', 'catalog.product.view'];

    public function properties(): array
    {
        return self::paginationProperties() + [
            'search'    => ['type' => 'string', 'maxLength' => 100, 'description' => 'جست‌وجو در نام یا کد'],
            'published' => ['type' => 'boolean', 'description' => 'فقط منتشرشده (true) یا منتشرنشده (false)'],
        ];
    }

    public function rules(): array
    {
        return self::paginationRules() + ['search' => ['nullable', 'string', 'max:100'], 'published' => ['nullable', 'boolean']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $q = Product::query()->with('category')->orderBy('sort')->orderBy('id')
            ->when(isset($args['search']), fn ($qq) => $qq->where(fn ($w) => $w->where('name', 'like', '%'.$args['search'].'%')->orWhere('code', 'like', '%'.$args['search'].'%')))
            ->when(array_key_exists('published', $args) && $args['published'] !== null, fn ($qq) => $qq->where('is_published', (bool) $args['published']));

        return $this->paginate($q, $args, fn (Product $p) => [
            'id'         => $p->id,
            'code'       => $p->code,
            'name'       => $p->name,
            'slug'       => $p->slug,
            'category'   => $p->category?->title,
            'summary'    => $p->summary,
            'published'  => (bool) $p->is_published,
            'min_active_price' => self::money($p->minPrice()),
        ]);
    }
}
