<?php

namespace App\AI\Tools\Sets\Sales;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Carbon;

/** گزارش فروش بازه‌ای — اعداد مستقیم از جداول سفارش و پرداخت (بدون برآورد) */
class GetSalesReport extends ToolDefinition
{
    public string $name = 'get_sales_report';
    public string $title = 'گزارش فروش';
    public string $description = 'گزارش فروش یک بازه: تعداد و مبلغ سفارش‌ها بر اساس وضعیت، وصولی تأییدشده، مانده، و پرفروش‌ترین محصولات. پیش‌فرض: ۳۰ روز اخیر.';
    public string $group = 'sales';
    public string|array $permission = ['ai.mcp.access', 'sales.order.view'];

    public function properties(): array
    {
        return [
            'from_date' => ['type' => 'string', 'format' => 'date', 'description' => 'از تاریخ میلادی YYYY-MM-DD'],
            'to_date'   => ['type' => 'string', 'format' => 'date', 'description' => 'تا تاریخ میلادی YYYY-MM-DD'],
        ];
    }

    public function rules(): array
    {
        return ['from_date' => ['nullable', 'date'], 'to_date' => ['nullable', 'date', 'after_or_equal:from_date']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $from = isset($args['from_date']) ? Carbon::parse($args['from_date'])->startOfDay() : now()->subDays(30)->startOfDay();
        $to = isset($args['to_date']) ? Carbon::parse($args['to_date'])->endOfDay() : now()->endOfDay();

        $orders = ListOrders::scoped($ctx)->whereBetween('created_at', [$from, $to]);
        $byStatus = (clone $orders)->selectRaw('status, count(*) as c, coalesce(sum(final_amount),0) as s')->groupBy('status')->get()
            ->map(fn ($r) => ['status' => self::status($r->status), 'count' => (int) $r->c, 'amount' => self::money((int) $r->s)])->values()->all();

        $valid = (clone $orders)->whereNotIn('status', ['canceled', 'lost', 'draft']);
        $orderIds = (clone $valid)->pluck('id');

        $u = $ctx->user;
        $collected = $u->can('sales.payment.view')
            ? Payment::where('status', 'confirmed')->whereBetween('paid_at', [$from, $to])
                ->when(! $u->can('sales.payment.view_all'), fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $u->id)))
                ->sum('amount')
            : null;

        $top = OrderItem::query()->whereIn('order_id', $orderIds)
            ->selectRaw('product_name, sum(quantity) as qty, sum(line_total) as total')
            ->groupBy('product_name')->orderByDesc('total')->take(5)->get()
            ->map(fn ($r) => ['product' => $r->product_name, 'quantity' => (int) $r->qty, 'amount' => self::money((int) $r->total)])->all();

        return [
            'period'           => ['from' => self::date($from), 'to' => self::date($to)],
            'orders_by_status' => $byStatus,
            'valid_orders'     => ['count' => $orderIds->count(), 'amount' => self::money((clone $valid)->sum('final_amount'))],
            'collected_confirmed_payments' => $collected === null ? 'بدون مجوز مشاهده پرداخت' : self::money($collected),
            'top_products'     => $top,
            'note'             => 'سفارش‌های لغوشده، ازدست‌رفته و پیش‌نویس در «valid_orders» محاسبه نمی‌شوند.',
        ];
    }
}
