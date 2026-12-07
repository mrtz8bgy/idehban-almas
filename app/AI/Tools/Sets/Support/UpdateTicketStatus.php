<?php

namespace App\AI\Tools\Sets\Support;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use App\Enums\TicketStatus;
use App\Services\Support\TicketService;
use Illuminate\Validation\Rule;

class UpdateTicketStatus extends ToolDefinition
{
    public string $name = 'update_ticket_status';
    public string $title = 'تغییر وضعیت تیکت';
    public string $description = 'تغییر وضعیت تیکت طبق گردش‌کار مجاز سامانه. بستن تیکت مجوز support.ticket.close لازم دارد.';
    public string $group = 'support';
    public string|array $permission = ['ai.mcp.access', 'support.ticket.respond'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return [
            'ticket_id' => ['type' => 'integer'],
            'status'    => ['type' => 'string', 'enum' => array_column(TicketStatus::cases(), 'value')],
            'note'      => ['type' => 'string', 'maxLength' => 1000],
        ];
    }

    public function required(): array
    {
        return ['ticket_id', 'status'];
    }

    public function rules(): array
    {
        return ['ticket_id' => ['required', 'integer'], 'status' => ['required', Rule::in(array_column(TicketStatus::cases(), 'value'))], 'note' => ['nullable', 'string', 'max:1000']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $t = ListTickets::scoped($ctx)->findOrFail($args['ticket_id']);
        $to = TicketStatus::from($args['status']);
        if ($to === TicketStatus::Closed ? ! $ctx->user->can('close', $t) : ! $ctx->user->can('respond', $t)) {
            throw ToolException::denied();
        }
        app(TicketService::class)->changeStatus($t, $to, $ctx->user, $args['note'] ?? null);

        return ['message' => "وضعیت تیکت {$t->code} به «{$to->label()}» تغییر کرد."];
    }
}
