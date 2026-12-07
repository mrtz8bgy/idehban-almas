<?php

namespace App\AI\Tools\Sets\Catalog;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\ProductPrice;

class ListPricing extends ToolDefinition
{
    public string $name = 'list_pricing';
    public string $title = 'فهرست تعرفه‌ها';
    public string $description = 'تعرفه‌های ثبت‌شده محصولات (فعلی و تاریخچه) با وضعیت تأیید، تاریخ اعتبار و مبلغ به ریال و تومان.';
    public string $group = 'catalog';
    public string|array $permission = ['ai.mcp.access', 'catalog.price.view'];

    public function properties(): array
    {
        return self::paginationProperties() + [
            'product_id'  => ['type' => 'integer', 'description' => 'فقط تعرفه‌های این محصول'],
            'active_only' => ['type' => 'boolean', 'description' => 'فقط تعرفه‌های فعال'],
            'pending_approval' => ['type' => 'boolean', 'description' => 'فقط تعرفه‌های در انتظار تأیید'],
        ];
    }

    public function rules(): array
    {
        return self::paginationRules() + ['product_id' => ['nullable', 'integer'], 'active_only' => ['nullable', 'boolean'], 'pending_approval' => ['nullable', 'boolean']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $q = ProductPrice::query()->with(['product', 'plan'])->latest('id')
            ->when(isset($args['product_id']), fn ($qq) => $qq->where('product_id', $args['product_id']))
            ->when(! empty($args['active_only']), fn ($qq) => $qq->where('is_active', true))
            ->when(! empty($args['pending_approval']), fn ($qq) => $qq->where('is_active', false)->whereNull('approved_by')->whereNull('valid_to'));

        return $this->paginate($q, $args, fn (ProductPrice $p) => [
            'id'         => $p->id,
            'product'    => ['id' => $p->product_id, 'name' => $p->product?->name],
            'plan'       => $p->plan ? ['id' => $p->plan_id, 'title' => $p->plan->title] : null,
            'amount'     => self::money($p->amount),
            'is_active'  => (bool) $p->is_active,
            'approved'   => $p->approved_by !== null,
            'valid_from' => self::date($p->valid_from),
            'valid_to'   => self::date($p->valid_to),
            'note'       => $p->note,
        ]);
    }
}
