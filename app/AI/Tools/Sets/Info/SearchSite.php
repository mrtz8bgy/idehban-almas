<?php

namespace App\AI\Tools\Sets\Info;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Product;
use App\Models\Ticket;

/** جست‌وجوی سراسری — هر بخش فقط در صورت داشتن مجوز و با رعایت قاعده مالکیت */
class SearchSite extends ToolDefinition
{
    public string $name = 'search_site';
    public string $title = 'جست‌وجوی سراسری';
    public string $description = 'جست‌وجو در محصولات، مشتریان، سرنخ‌ها، سفارش‌ها و تیکت‌ها با نام، کد یا موبایل؛ فقط در بخش‌هایی که کاربر مجوز دارد.';
    public string $group = 'info';
    public string|array $permission = 'ai.mcp.access';

    public function properties(): array
    {
        return ['query' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 100, 'description' => 'عبارت جست‌وجو (نام، کد یا موبایل)']];
    }

    public function required(): array
    {
        return ['query'];
    }

    public function rules(): array
    {
        return ['query' => ['required', 'string', 'min:2', 'max:100']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $u = $ctx->user;
        $q = trim(to_en_digits($args['query']));
        $like = '%'.addcslashes($q, '%_\\').'%';
        $out = [];

        if ($u->can('catalog.product.view')) {
            $out['products'] = Product::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like))
                ->take(10)->get()->map(fn ($p) => ['id' => $p->id, 'code' => $p->code, 'name' => $p->name, 'published' => (bool) $p->is_published])->all();
        }
        if ($u->can('crm.customer.view')) {
            $out['customers'] = Customer::query()
                ->when(! $u->can('crm.customer.view_all'), fn ($qq) => $qq->where('owner_user_id', $u->id))
                ->where(fn ($w) => $w->where('display_name', 'like', $like)->orWhere('mobile', 'like', $like)->orWhere('code', 'like', $like))
                ->take(10)->get()->map(fn ($c) => ['id' => $c->id, 'code' => $c->code, 'name' => $c->display_name, 'mobile' => $c->mobile])->all();
        }
        if ($u->can('crm.lead.view')) {
            $out['leads'] = Lead::query()
                ->when(! $u->can('crm.lead.view_all'), fn ($qq) => $qq->where(fn ($w) => $w->where('owner_user_id', $u->id)->orWhere('marketer_user_id', $u->id)))
                ->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('mobile', 'like', $like)->orWhere('code', 'like', $like))
                ->take(10)->get()->map(fn ($l) => ['id' => $l->id, 'code' => $l->code, 'name' => $l->full_name, 'mobile' => $l->mobile])->all();
        }
        if ($u->can('sales.order.view')) {
            $out['orders'] = Order::query()
                ->when(! $u->can('sales.order.view_all'), fn ($qq) => $qq->whereHas('customer', fn ($w) => $w->where('owner_user_id', $u->id)))
                ->where(fn ($w) => $w->where('code', 'like', $like)->orWhereHas('customer', fn ($c) => $c->where('display_name', 'like', $like)))
                ->take(10)->get()->map(fn ($o) => ['id' => $o->id, 'code' => $o->code, 'status' => self::status($o->status), 'final_amount' => self::money($o->final_amount)])->all();
        }
        if ($u->can('support.ticket.view')) {
            $out['tickets'] = Ticket::query()
                ->when(! $u->can('support.ticket.view_all'), fn ($qq) => $qq->where('assignee_id', $u->id))
                ->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('subject', 'like', $like))
                ->take(10)->get()->map(fn ($t) => ['id' => $t->id, 'code' => $t->code, 'subject' => $t->subject, 'status' => self::status($t->status)])->all();
        }

        return ['query' => $q, 'results' => $out];
    }
}
