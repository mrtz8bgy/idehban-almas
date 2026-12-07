<?php

namespace App\AI\Tools\Sets\Support;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use App\Models\User;
use App\Services\Support\TicketService;

class AssignTicket extends ToolDefinition
{
    public string $name = 'assign_ticket';
    public string $title = 'تخصیص تیکت به کارشناس';
    public string $description = 'تخصیص یا ارجاع تیکت به یک کارشناس فعال دارای مجوز پاسخ تیکت.';
    public string $group = 'support';
    public string|array $permission = ['ai.mcp.access', 'support.ticket.assign'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return ['ticket_id' => ['type' => 'integer'], 'assignee_id' => ['type' => 'integer', 'description' => 'شناسه کاربر کارشناس'], 'note' => ['type' => 'string', 'maxLength' => 500]];
    }

    public function required(): array
    {
        return ['ticket_id', 'assignee_id'];
    }

    public function rules(): array
    {
        return ['ticket_id' => ['required', 'integer'], 'assignee_id' => ['required', 'integer', 'exists:users,id'], 'note' => ['nullable', 'string', 'max:500']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $t = ListTickets::scoped($ctx)->findOrFail($args['ticket_id']);
        $assignee = User::findOrFail($args['assignee_id']);
        if (! $assignee->isActive() || ! $assignee->can('support.ticket.respond')) {
            throw new ToolException('کاربر انتخابی کارشناس فعال پشتیبانی نیست.', 'invalid_assignee', 'validation_error');
        }
        app(TicketService::class)->assign($t, $assignee->id, $ctx->user, $args['note'] ?? 'تخصیص با دستیار هوش مصنوعی');

        return ['message' => "تیکت {$t->code} به {$assignee->fullname} تخصیص یافت."];
    }
}
