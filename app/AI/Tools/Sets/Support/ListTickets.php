<?php

namespace App\AI\Tools\Sets\Support;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Validation\Rule;

class ListTickets extends ToolDefinition
{
    public string $name = 'list_tickets';
    public string $title = 'فهرست تیکت‌ها';
    public string $description = 'فهرست تیکت‌های پشتیبانی با فیلتر وضعیت، اولویت، نقض SLA و متن. کارشناس فقط تیکت‌های تخصیص‌یافته به خود را می‌بیند.';
    public string $group = 'support';
    public string|array $permission = ['ai.mcp.access', 'support.ticket.view'];

    public function properties(): array
    {
        return self::paginationProperties() + [
            'status'   => ['type' => 'string', 'enum' => array_column(TicketStatus::cases(), 'value')],
            'priority' => ['type' => 'string', 'enum' => array_column(TicketPriority::cases(), 'value')],
            'search'   => ['type' => 'string', 'maxLength' => 100],
            'open_only' => ['type' => 'boolean', 'description' => 'فقط تیکت‌های باز (حل‌نشده)'],
            'sla_breached' => ['type' => 'boolean'],
        ];
    }

    public function rules(): array
    {
        return self::paginationRules() + [
            'status' => ['nullable', Rule::in(array_column(TicketStatus::cases(), 'value'))],
            'priority' => ['nullable', Rule::in(array_column(TicketPriority::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:100'], 'open_only' => ['nullable', 'boolean'], 'sla_breached' => ['nullable', 'boolean'],
        ];
    }

    public static function scoped(ToolContext $ctx)
    {
        $u = $ctx->user;

        return Ticket::query()->when(! $u->can('support.ticket.view_all'), fn ($q) => $q->where('assignee_id', $u->id));
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $s = isset($args['search']) ? '%'.to_en_digits($args['search']).'%' : null;
        $q = self::scoped($ctx)->with(['customer:id,code,display_name', 'assignee:id,fullname', 'category:id,title'])->latest('id')
            ->when(isset($args['status']), fn ($qq) => $qq->where('status', $args['status']))
            ->when(isset($args['priority']), fn ($qq) => $qq->where('priority', $args['priority']))
            ->when(! empty($args['open_only']), fn ($qq) => $qq->whereNotIn('status', ['resolved', 'closed']))
            ->when(! empty($args['sla_breached']), fn ($qq) => $qq->where(fn ($w) => $w->whereNotNull('sla_response_breached_at')->orWhereNotNull('sla_resolve_breached_at')))
            ->when($s, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', $s)->orWhere('subject', 'like', $s)));

        return $this->paginate($q, $args, fn (Ticket $t) => [
            'id' => $t->id, 'code' => $t->code, 'subject' => $t->subject,
            'status' => self::status($t->status), 'priority' => self::status($t->priority),
            'customer' => $t->customer?->display_name, 'assignee' => $t->assignee?->fullname, 'category' => $t->category?->title,
            'sla_resolve_due' => self::date($t->sla_resolve_due), 'created_at' => self::date($t->created_at),
        ]);
    }
}
