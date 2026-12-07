<?php

namespace App\AI\Tools\Sets\Sales;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;

class GetOrder extends ToolDefinition
{
    public string $name = 'get_order';
    public string $title = 'جزئیات سفارش';
    public string $description = 'جزئیات یک سفارش: اقلام با قیمت snapshot، وضعیت، تاریخچه وضعیت، پرداخت‌ها و مانده.';
    public string $group = 'sales';
    public string|array $permission = ['ai.mcp.access', 'sales.order.view'];

    public function properties(): array
    {
        return ['id' => ['type' => 'integer'], 'code' => ['type' => 'string', 'description' => 'کد سفارش (به‌جای شناسه)']];
    }

    public function rules(): array
    {
        return ['id' => ['nullable', 'integer', 'required_without:code'], 'code' => ['nullable', 'string', 'max:40']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $o = ListOrders::scoped($ctx)->with(['customer', 'items', 'payments'])
            ->when(isset($args['id']), fn ($q) => $q->whereKey($args['id']), fn ($q) => $q->where('code', $args['code']))
            ->firstOrFail();

        return [
            'id'       => $o->id,
            'code'     => $o->code,
            'status'   => self::status($o->status),
            'source'   => $o->source,
            'customer' => $o->customer ? ['id' => $o->customer->id, 'code' => $o->customer->code, 'name' => $o->customer->display_name] : null,
            'items'    => $o->items->map(fn ($i) => [
                'product' => $i->product_name, 'plan' => $i->plan_title, 'quantity' => $i->quantity,
                'unit_price' => self::money($i->unit_price), 'line_total' => self::money($i->line_total),
            ])->all(),
            'total_amount'    => self::money($o->total_amount),
            'discount_amount' => self::money($o->discount_amount),
            'final_amount'    => self::money($o->final_amount),
            'paid'            => self::money($o->confirmedPaid()),
            'remaining'       => self::money($o->remainingAmount()),
            'payments'        => $o->payments->map(fn ($p) => [
                'code' => $p->code, 'amount' => self::money($p->amount), 'status' => self::status($p->status),
                'method' => $p->method, 'paid_at' => self::date($p->paid_at),
            ])->all(),
            'note'       => $o->note,
            'created_at' => self::date($o->created_at),
            'admin_url'  => route('admin.orders.show', $o),
        ];
    }
}
