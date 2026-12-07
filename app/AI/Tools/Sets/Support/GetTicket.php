<?php

namespace App\AI\Tools\Sets\Support;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;

class GetTicket extends ToolDefinition
{
    public string $name = 'get_ticket';
    public string $title = 'جزئیات تیکت';
    public string $description = 'جزئیات تیکت با پیام‌ها (یادداشت‌های خصوصی فقط برای کارشناسان دارای مجوز پاسخ)، SLA و کارشناس مسئول.';
    public string $group = 'support';
    public string|array $permission = ['ai.mcp.access', 'support.ticket.view'];

    public function properties(): array
    {
        return ['id' => ['type' => 'integer'], 'code' => ['type' => 'string']];
    }

    public function rules(): array
    {
        return ['id' => ['nullable', 'integer', 'required_without:code'], 'code' => ['nullable', 'string', 'max:30']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $t = ListTickets::scoped($ctx)->with(['customer', 'assignee', 'category'])
            ->when(isset($args['id']), fn ($q) => $q->whereKey($args['id']), fn ($q) => $q->where('code', $args['code']))
            ->firstOrFail();
        $canPrivate = $ctx->user->can('support.ticket.respond');

        return [
            'id' => $t->id, 'code' => $t->code, 'subject' => $t->subject, 'body' => $t->body, 'channel' => $t->channel,
            'status' => self::status($t->status), 'priority' => self::status($t->priority),
            'customer' => $t->customer ? ['id' => $t->customer->id, 'code' => $t->customer->code, 'name' => $t->customer->display_name] : null,
            'assignee' => $t->assignee?->fullname, 'category' => $t->category?->title,
            'sla' => ['first_response_due' => self::date($t->sla_first_response_due), 'resolve_due' => self::date($t->sla_resolve_due), 'first_response_at' => self::date($t->first_response_at)],
            'messages' => $t->messages()->when(! $canPrivate, fn ($q) => $q->where('is_private', false))->with('sender:id,fullname')
                ->orderBy('id')->take(50)->get()->map(fn ($m) => [
                    'from' => $m->sender_role, 'sender' => $m->sender?->fullname, 'body' => $m->body, 'private' => (bool) $m->is_private, 'at' => self::date($m->created_at),
                ])->all(),
            'admin_url' => route('admin.tickets.show', $t),
        ];
    }
}
