<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;

/** پرونده و سابقه مشتری — یادداشت‌های خصوصی دیگران نمایش داده نمی‌شود */
class GetCustomer extends ToolDefinition
{
    public string $name = 'get_customer';
    public string $title = 'پرونده و سابقه مشتری';
    public string $description = 'پرونده مشتری با سابقه: فعالیت‌ها و پیگیری‌ها، یادداشت‌ها، سفارش‌ها و تیکت‌های اخیر.';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.customer.view'];

    public function properties(): array
    {
        return ['id' => ['type' => 'integer'], 'code' => ['type' => 'string', 'description' => 'کد مشتری (به‌جای شناسه)']];
    }

    public function rules(): array
    {
        return ['id' => ['nullable', 'integer', 'required_without:code'], 'code' => ['nullable', 'string', 'max:30']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $u = $ctx->user;
        $c = Scopes::customers($u)->with('owner')
            ->when(isset($args['id']), fn ($q) => $q->whereKey($args['id']), fn ($q) => $q->where('code', $args['code']))
            ->firstOrFail();

        $out = [
            'id' => $c->id, 'code' => $c->code, 'name' => $c->display_name, 'type' => $c->type,
            'mobile' => $c->mobile, 'phone' => $c->phone, 'email' => $c->email, 'city' => $c->city,
            'business_field' => $c->business_field, 'status' => $c->status, 'owner' => $c->owner?->fullname,
            'acquisition_source' => $c->acquisition_source, 'description' => $c->description,
            'created_at' => self::date($c->created_at),
            'activities' => $c->activities()->latest('occurred_at')->take(10)->get()->map(fn ($a) => [
                'type' => $a->type instanceof \BackedEnum ? $a->type->value : $a->type, 'title' => $a->title, 'outcome' => $a->outcome,
                'occurred_at' => self::date($a->occurred_at), 'next_follow_up_at' => self::date($a->next_follow_up_at),
            ])->all(),
            'notes' => $c->notes()->where(fn ($q) => $q->where('is_private', false)->orWhere('author_id', $u->id))
                ->latest()->take(10)->get()->map(fn ($n) => ['body' => $n->body, 'at' => self::date($n->created_at)])->all(),
            'admin_url' => route('admin.customers.show', $c),
        ];

        if ($u->can('sales.order.view')) {
            $out['orders'] = \App\AI\Tools\Sets\Sales\ListOrders::scoped($ctx)->where('customer_id', $c->id)->latest('id')->take(10)->get()->map(fn ($o) => [
                'code' => $o->code, 'status' => self::status($o->status), 'final_amount' => self::money($o->final_amount), 'created_at' => self::date($o->created_at),
            ])->all();
        }
        if ($u->can('support.ticket.view')) {
            $out['tickets'] = \App\AI\Tools\Sets\Support\ListTickets::scoped($ctx)->where('customer_id', $c->id)->latest('id')->take(10)->get()->map(fn ($t) => [
                'code' => $t->code, 'subject' => $t->subject, 'status' => self::status($t->status), 'created_at' => self::date($t->created_at),
            ])->all();
        }

        return $out;
    }
}
