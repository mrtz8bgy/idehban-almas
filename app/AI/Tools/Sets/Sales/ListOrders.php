<?php

namespace App\AI\Tools\Sets\Sales;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Validation\Rule;

class ListOrders extends ToolDefinition
{
    public string $name = 'list_orders';
    public string $title = 'فهرست سفارش‌ها';
    public string $description = 'فهرست/جست‌وجوی سفارش‌ها با فیلتر وضعیت، بازه تاریخ، کد یا نام مشتری و «پرداخت‌نشده». کارشناسان فقط سفارش مشتریان خود را می‌بینند.';
    public string $group = 'sales';
    public string|array $permission = ['ai.mcp.access', 'sales.order.view'];

    public function properties(): array
    {
        return self::paginationProperties() + [
            'status'    => ['type' => 'string', 'enum' => array_column(OrderStatus::cases(), 'value'), 'description' => 'وضعیت سفارش'],
            'search'    => ['type' => 'string', 'maxLength' => 100, 'description' => 'کد سفارش یا نام مشتری'],
            'from_date' => ['type' => 'string', 'format' => 'date', 'description' => 'از تاریخ (میلادی YYYY-MM-DD)'],
            'to_date'   => ['type' => 'string', 'format' => 'date', 'description' => 'تا تاریخ (میلادی YYYY-MM-DD)'],
            'unpaid'    => ['type' => 'boolean', 'description' => 'فقط سفارش‌های دارای مانده پرداخت'],
        ];
    }

    public function rules(): array
    {
        return self::paginationRules() + [
            'status'    => ['nullable', Rule::in(array_column(OrderStatus::cases(), 'value'))],
            'search'    => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date'],
            'to_date'   => ['nullable', 'date', 'after_or_equal:from_date'],
            'unpaid'    => ['nullable', 'boolean'],
        ];
    }

    public static function scoped(ToolContext $ctx)
    {
        $u = $ctx->user;

        return Order::query()->when(! $u->can('sales.order.view_all'),
            fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $u->id)));
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $q = self::scoped($ctx)->with('customer')->latest('id')
            ->when(isset($args['status']), fn ($qq) => $qq->where('status', $args['status']))
            ->when(isset($args['from_date']), fn ($qq) => $qq->whereDate('created_at', '>=', $args['from_date']))
            ->when(isset($args['to_date']), fn ($qq) => $qq->whereDate('created_at', '<=', $args['to_date']))
            ->when(isset($args['search']), fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', '%'.$args['search'].'%')
                ->orWhereHas('customer', fn ($c) => $c->where('display_name', 'like', '%'.$args['search'].'%'))))
            ->when(! empty($args['unpaid']), fn ($qq) => $qq->whereNotIn('status', ['canceled', 'lost', 'draft'])
                ->whereRaw('final_amount > (select coalesce(sum(amount),0) from payments where payments.order_id = orders.id and payments.status = ?)', ['confirmed']));

        return $this->paginate($q, $args, fn (Order $o) => [
            'id'           => $o->id,
            'code'         => $o->code,
            'customer'     => $o->customer ? ['id' => $o->customer->id, 'name' => $o->customer->display_name] : null,
            'status'       => self::status($o->status),
            'final_amount' => self::money($o->final_amount),
            'paid'         => self::money($o->confirmedPaid()),
            'remaining'    => self::money($o->remainingAmount()),
            'created_at'   => self::date($o->created_at),
        ]);
    }
}
