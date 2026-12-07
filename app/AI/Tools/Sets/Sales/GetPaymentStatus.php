<?php

namespace App\AI\Tools\Sets\Sales;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Payment;
use Illuminate\Validation\Rule;

class GetPaymentStatus extends ToolDefinition
{
    public string $name = 'get_payment_status';
    public string $title = 'وضعیت پرداخت‌ها';
    public string $description = 'فهرست پرداخت‌ها با وضعیت (در انتظار/تأییدشده/ردشده)، روش و مبلغ؛ قابل فیلتر بر اساس سفارش یا وضعیت. بدون اطلاعات بانکی حساس.';
    public string $group = 'sales';
    public string|array $permission = ['ai.mcp.access', 'sales.payment.view'];

    public function properties(): array
    {
        return self::paginationProperties() + [
            'order_code' => ['type' => 'string', 'description' => 'کد سفارش'],
            'status'     => ['type' => 'string', 'enum' => ['pending', 'confirmed', 'rejected']],
        ];
    }

    public function rules(): array
    {
        return self::paginationRules() + ['order_code' => ['nullable', 'string', 'max:40'], 'status' => ['nullable', Rule::in(['pending', 'confirmed', 'rejected'])]];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $u = $ctx->user;
        $q = Payment::query()->with(['order', 'customer'])->latest('id')
            ->when(! $u->can('sales.payment.view_all'), fn ($qq) => $qq->whereHas('customer', fn ($w) => $w->where('owner_user_id', $u->id)))
            ->when(isset($args['order_code']), fn ($qq) => $qq->whereHas('order', fn ($w) => $w->where('code', $args['order_code'])))
            ->when(isset($args['status']), fn ($qq) => $qq->where('status', $args['status']));

        return $this->paginate($q, $args, fn (Payment $p) => [
            'code'     => $p->code,
            'order'    => $p->order?->code,
            'customer' => $p->customer?->display_name,
            'amount'   => self::money($p->amount),
            'status'   => self::status($p->status),
            'method'   => $p->method,
            'paid_at'  => self::date($p->paid_at),
            'confirmed_at' => self::date($p->confirmed_at),
        ]);
    }
}
