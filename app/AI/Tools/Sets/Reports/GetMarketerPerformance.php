<?php

namespace App\AI\Tools\Sets\Reports;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Attribution;
use App\Models\Commission;
use App\Models\Marketer;
use App\Models\ReferralVisit;
use Illuminate\Support\Carbon;

/** عملکرد بازاریابان: بازدید معرف، انتساب سفارش، فروش و پورسانت */
class GetMarketerPerformance extends ToolDefinition
{
    public string $name = 'get_marketer_performance';
    public string $title = 'عملکرد بازاریابان';
    public string $description = 'عملکرد بازاریابان در بازه زمانی: بازدیدهای لینک معرف، سفارش‌های منتسب، مبلغ فروش منتسب و پورسانت (در انتظار/قابل پرداخت/پرداخت‌شده). مرتب‌شده بر اساس فروش.';
    public string $group = 'reports';
    public string|array $permission = ['ai.mcp.access', 'mlm.marketer.view'];

    public function properties(): array
    {
        return ['from_date' => ['type' => 'string', 'format' => 'date'], 'to_date' => ['type' => 'string', 'format' => 'date'], 'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]];
    }

    public function rules(): array
    {
        return ['from_date' => ['nullable', 'date'], 'to_date' => ['nullable', 'date'], 'limit' => ['nullable', 'integer', 'min:1', 'max:50']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $from = isset($args['from_date']) ? Carbon::parse($args['from_date'])->startOfDay() : now()->subDays(30)->startOfDay();
        $to = isset($args['to_date']) ? Carbon::parse($args['to_date'])->endOfDay() : now()->endOfDay();

        $rows = Marketer::with('user:id,fullname')->get()->map(function (Marketer $m) use ($from, $to) {
            // ستون‌ها با نام جدول مشخص می‌شوند (join با orders در ادامه — جلوگیری از ابهام created_at)
            $attr = Attribution::where('attributions.marketer_id', $m->id)->whereBetween('attributions.created_at', [$from, $to]);
            $comm = Commission::where('marketer_id', $m->id)->whereBetween('created_at', [$from, $to]);

            return [
                'marketer'        => $m->user?->fullname,
                'code'            => $m->code,
                'status'          => self::status($m->status),
                'referral_visits' => ReferralVisit::where('marketer_id', $m->id)->whereBetween('visited_at', [$from, $to])->count(),
                'attributed_orders' => (clone $attr)->count(),
                'attributed_sales'  => (int) (clone $attr)->join('orders', 'orders.id', '=', 'attributions.order_id')
                    ->whereNotIn('orders.status', ['canceled', 'lost'])->sum('orders.final_amount'),
                'commission' => (clone $comm)->selectRaw('status, sum(amount) s')->groupBy('status')->pluck('s', 'status')
                    ->mapWithKeys(fn ($v, $k) => [($k instanceof \BackedEnum ? $k->value : $k) => self::money((int) $v)]),
            ];
        })->sortByDesc('attributed_sales')->take($args['limit'] ?? 20)->values()
            ->map(fn ($r) => array_merge($r, ['attributed_sales' => self::money($r['attributed_sales'])]));

        return ['period' => ['from' => self::date($from), 'to' => self::date($to)], 'marketers' => $rows->all(), 'total_marketers' => Marketer::count()];
    }
}
