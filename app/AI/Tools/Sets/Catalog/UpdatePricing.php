<?php

namespace App\AI\Tools\Sets\Catalog;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use App\Models\Product;
use App\Services\Sales\CatalogService;

/** ثبت تعرفه جدید با همان گردش‌کار snapshot و تأیید تعرفه سامانه (CatalogService::createPrice) */
class UpdatePricing extends ToolDefinition
{
    public string $name = 'update_pricing';
    public string $title = 'ثبت تعرفه جدید';
    public string $description = 'ثبت قیمت جدید برای محصول یا پلن (ورودی به تومان). تعرفه قبلی همان دامنه بسته می‌شود و سفارش‌های قبلی قیمت snapshot خود را حفظ می‌کنند. عملیات حساس: نیازمند تأیید مدیر.';
    public string $group = 'catalog';
    public string|array $permission = ['ai.mcp.access', 'catalog.price.create'];
    public bool $readOnly = false;
    public bool $sensitive = true;

    public function properties(): array
    {
        return [
            'product_id'   => ['type' => 'integer'],
            'plan_id'      => ['type' => 'integer', 'description' => 'اختیاری — شناسه پلن همان محصول'],
            'amount_toman' => ['type' => 'integer', 'minimum' => 100, 'description' => 'مبلغ به تومان'],
            'note'         => ['type' => 'string', 'maxLength' => 500],
        ];
    }

    public function required(): array
    {
        return ['product_id', 'amount_toman'];
    }

    public function rules(): array
    {
        return [
            'product_id'   => ['required', 'integer', 'exists:products,id'],
            'plan_id'      => ['nullable', 'integer'],
            'amount_toman' => ['required', 'integer', 'min:100', 'max:100000000000'],
            'note'         => ['nullable', 'string', 'max:500'],
        ];
    }

    public function precheck(array $args, ToolContext $ctx): void
    {
        $p = Product::findOrFail($args['product_id']);
        if (! empty($args['plan_id']) && ! $p->plans()->whereKey($args['plan_id'])->exists()) {
            throw new ToolException('پلن انتخابی متعلق به این محصول نیست.', 'invalid_plan', 'validation_error');
        }
    }

    public function summarize(array $args, ToolContext $ctx): string
    {
        $p = Product::find($args['product_id']);
        $current = $p?->currentPrice($args['plan_id'] ?? null)?->amount;
        $plan = ! empty($args['plan_id']) ? $p?->plans()->find($args['plan_id'])?->title : null;

        return 'تغییر قیمت «'.($p?->name ?? '#'.$args['product_id']).'»'.($plan ? " — پلن {$plan}" : '')
            .' از '.($current ? money_fa($current) : 'بدون تعرفه فعال')
            .' به '.money_fa(toman_to_rial($args['amount_toman']));
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $this->precheck($args, $ctx);
        $p = Product::findOrFail($args['product_id']);
        $price = app(CatalogService::class)->createPrice($p, [
            'plan_id' => $args['plan_id'] ?? null,
            'amount'  => toman_to_rial($args['amount_toman']),
            'note'    => trim(($args['note'] ?? '').' [ثبت از طریق دستیار هوش مصنوعی]'),
        ], $ctx->user);

        return [
            'message'   => $price->is_active ? 'تعرفه جدید ثبت و فعال شد.' : 'تعرفه ثبت شد و در انتظار تأیید مدیر قیمت‌گذاری است.',
            'price_id'  => $price->id,
            'amount'    => self::money($price->amount),
            'is_active' => (bool) $price->is_active,
        ];
    }
}
