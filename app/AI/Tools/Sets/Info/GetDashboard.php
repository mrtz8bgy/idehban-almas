<?php

namespace App\AI\Tools\Sets\Info;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Reminder;
use App\Models\Ticket;

/** خلاصه داشبورد بر پایه مجوزهای کاربر (همان قواعد مالکیت داشبورد مدیریتی) */
class GetDashboard extends ToolDefinition
{
    public string $name = 'get_dashboard';
    public string $title = 'خلاصه داشبورد';
    public string $description = 'شاخص‌های کلیدی سامانه متناسب با نقش کاربر: سفارش‌ها، وصولی، مشتریان، سرنخ‌ها، تیکت‌های باز و یادآورهای امروز. مبالغ به ریال و تومان.';
    public string $group = 'info';
    public string|array $permission = 'ai.mcp.access';

    public function handle(array $args, ToolContext $ctx): array
    {
        $u = $ctx->user;
        $out = ['generated_at' => self::date(now())];

        if ($u->can('sales.order.view')) {
            $orders = Order::query()->when(! $u->can('sales.order.view_all'),
                fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $u->id)));
            $out['sales'] = [
                'orders_this_month' => (clone $orders)->where('created_at', '>=', now()->startOfMonth())->count(),
                'open_orders'       => (clone $orders)->whereNotIn('status', ['canceled', 'lost', 'delivered'])->count(),
                'orders_under_review' => (clone $orders)->where('status', 'under_review')->count(),
            ];
        }
        if ($u->can('sales.payment.view')) {
            $pay = Payment::query()->when(! $u->can('sales.payment.view_all'),
                fn ($q) => $q->whereHas('customer', fn ($w) => $w->where('owner_user_id', $u->id)));
            $out['payments'] = [
                'confirmed_this_month' => self::money((clone $pay)->where('status', 'confirmed')->where('paid_at', '>=', now()->startOfMonth())->sum('amount')),
                'pending_count'        => (clone $pay)->where('status', 'pending')->count(),
            ];
        }
        if ($u->can('crm.customer.view')) {
            $c = Customer::query()->when(! $u->can('crm.customer.view_all'), fn ($q) => $q->where('owner_user_id', $u->id));
            $out['customers'] = ['total' => (clone $c)->count(), 'new_this_month' => (clone $c)->where('created_at', '>=', now()->startOfMonth())->count()];
        }
        if ($u->can('crm.lead.view')) {
            $l = Lead::query()->when(! $u->can('crm.lead.view_all'),
                fn ($q) => $q->where(fn ($w) => $w->where('owner_user_id', $u->id)->orWhere('marketer_user_id', $u->id)));
            $out['leads'] = ['open' => (clone $l)->whereNull('converted_at')->count(), 'follow_up_today' => (clone $l)->whereDate('follow_up_at', today())->count()];
        }
        if ($u->can('support.ticket.view')) {
            $t = Ticket::query()->when(! $u->can('support.ticket.view_all'),
                fn ($q) => $q->where(fn ($w) => $w->where('assignee_id', $u->id)->orWhere('opener_id', $u->id)));
            $out['support'] = [
                'open_tickets' => (clone $t)->whereNotIn('status', ['resolved', 'closed'])->count(),
                'sla_breached' => (clone $t)->whereNotIn('status', ['resolved', 'closed'])->whereNotNull('sla_resolve_due')->where('sla_resolve_due', '<', now())->count(),
            ];
        }
        if ($u->can('catalog.product.view')) {
            $out['catalog'] = ['products' => Product::count(), 'published' => Product::where('is_published', true)->count()];
        }
        if ($u->can('crm.reminder.view')) {
            $out['my_reminders_today'] = Reminder::where('user_id', $u->id)->where('status', 'pending')->whereDate('due_at', '<=', today())->count();
        }

        return $out;
    }
}
