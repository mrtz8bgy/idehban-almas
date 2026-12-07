<?php

namespace App\AI\Tools\Sets\Reports;

use App\AI\Tools\Sets\Crm\Scopes;
use App\AI\Tools\Sets\Support\ListTickets;
use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use App\Models\LeadStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** آمار تحلیلی داخلی (مشتری، سرنخ/قیف، محصول، پشتیبانی) — آنالیتیکس بازدید سایت در سامانه وجود ندارد */
class GetStatistics extends ToolDefinition
{
    public string $name = 'get_statistics';
    public string $title = 'آمار و تحلیل';
    public string $description = 'آمار داخلی یک حوزه در بازه زمانی: customers (رشد مشتری و منبع جذب)، leads (قیف فروش و نرخ تبدیل)، products (فروش هر محصول)، support (تیکت‌ها و SLA). داده بازدید سایت ثبت نمی‌شود.';
    public string $group = 'reports';
    public string|array $permission = 'ai.mcp.access';

    public function properties(): array
    {
        return [
            'topic'     => ['type' => 'string', 'enum' => ['customers', 'leads', 'products', 'support']],
            'from_date' => ['type' => 'string', 'format' => 'date'],
            'to_date'   => ['type' => 'string', 'format' => 'date'],
        ];
    }

    public function required(): array
    {
        return ['topic'];
    }

    public function rules(): array
    {
        return ['topic' => ['required', Rule::in(['customers', 'leads', 'products', 'support'])], 'from_date' => ['nullable', 'date'], 'to_date' => ['nullable', 'date']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $from = isset($args['from_date']) ? Carbon::parse($args['from_date'])->startOfDay() : now()->subDays(90)->startOfDay();
        $to = isset($args['to_date']) ? Carbon::parse($args['to_date'])->endOfDay() : now()->endOfDay();
        $u = $ctx->user;
        $need = ['customers' => 'crm.customer.view', 'leads' => 'crm.lead.view', 'products' => 'catalog.product.view', 'support' => 'support.ticket.view'][$args['topic']];
        if (! $u->can($need)) {
            throw ToolException::denied("برای این گزارش مجوز «{$need}» لازم است.");
        }

        $period = ['from' => self::date($from), 'to' => self::date($to)];

        return $period + match ($args['topic']) {
            'customers' => (function () use ($u, $from, $to) {
                $base = Scopes::customers($u);

                return [
                    'total'       => (clone $base)->count(),
                    'new_in_period' => (clone $base)->whereBetween('created_at', [$from, $to])->count(),
                    'by_status'   => (clone $base)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
                    'by_source'   => (clone $base)->whereBetween('created_at', [$from, $to])->selectRaw("coalesce(acquisition_source, 'نامشخص') s, count(*) c")->groupBy('s')->pluck('c', 's'),
                    'by_type'     => (clone $base)->selectRaw('type, count(*) c')->groupBy('type')->pluck('c', 'type'),
                ];
            })(),
            'leads' => (function () use ($u, $from, $to) {
                $base = Scopes::leads($u)->whereBetween('created_at', [$from, $to]);
                $total = (clone $base)->count();
                $converted = (clone $base)->whereNotNull('converted_at')->count();
                $statuses = LeadStatus::orderBy('sort')->get()->keyBy('id');

                return [
                    'created_in_period' => $total,
                    'converted'         => $converted,
                    'conversion_rate_percent' => $total ? round($converted / $total * 100, 1) : 0,
                    'funnel'            => (clone $base)->selectRaw('status_id, count(*) c')->groupBy('status_id')->get()
                        ->map(fn ($r) => ['status' => $statuses[$r->status_id]->title ?? '—', 'count' => (int) $r->c])->values(),
                ];
            })(),
            'products' => [
                'products' => Product::count(),
                'published' => Product::where('is_published', true)->count(),
                'sales_by_product' => OrderItem::query()
                    // مدل موجود OrderItem رابطه order() ندارد؛ برای عدم تغییر مدل قبلی از زیرپرس‌وجو استفاده می‌شود
                    ->whereIn('order_id', Order::query()->select('id')->whereNotIn('status', ['canceled', 'lost', 'draft'])->whereBetween('created_at', [$from, $to])
                        ->when(! $u->can('sales.order.view_all'), fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $u->id))))
                    ->selectRaw('product_name, count(*) orders, sum(line_total) total')->groupBy('product_name')->orderByDesc('total')->get()
                    ->map(fn ($r) => ['product' => $r->product_name, 'order_lines' => (int) $r->orders, 'amount' => self::money((int) $r->total)])->values(),
            ],
            'support' => (function () use ($ctx, $from, $to) {
                $base = ListTickets::scoped($ctx)->whereBetween('created_at', [$from, $to]);

                return [
                    'created'   => (clone $base)->count(),
                    'resolved'  => (clone $base)->whereIn('status', ['resolved', 'closed'])->count(),
                    'response_sla_breached' => (clone $base)->whereNotNull('sla_response_breached_at')->count(),
                    'resolve_sla_breached'  => (clone $base)->whereNotNull('sla_resolve_breached_at')->count(),
                    'by_priority' => (clone $base)->selectRaw('priority, count(*) c')->groupBy('priority')->pluck('c', 'priority'),
                    'avg_satisfaction' => round((float) (clone $base)->whereNotNull('satisfaction_rating')->avg('satisfaction_rating'), 2),
                ];
            })(),
        };
    }
}
