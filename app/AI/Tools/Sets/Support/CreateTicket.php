<?php

namespace App\AI\Tools\Sets\Support;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Enums\TicketPriority;
use App\Models\TicketCategory;
use App\Services\Support\TicketService;
use Illuminate\Validation\Rule;

class CreateTicket extends ToolDefinition
{
    public string $name = 'create_ticket';
    public string $title = 'ایجاد تیکت';
    public string $description = 'ایجاد تیکت پشتیبانی از سمت کارشناس (کانال admin) برای یک مشتری؛ SLA بر اساس دسته و اولویت محاسبه می‌شود. بدون category_id فهرست دسته‌ها برگردانده می‌شود.';
    public string $group = 'support';
    public string|array $permission = ['ai.mcp.access', 'support.ticket.create'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return [
            'category_id' => ['type' => 'integer'],
            'customer_id' => ['type' => 'integer'],
            'subject'     => ['type' => 'string', 'maxLength' => 190],
            'body'        => ['type' => 'string', 'maxLength' => 5000],
            'priority'    => ['type' => 'string', 'enum' => TicketPriority::values()],
        ];
    }

    public function required(): array
    {
        return ['category_id', 'subject', 'body'];
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('ticket_categories', 'id')->where('is_active', true)],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'subject' => ['required', 'string', 'max:190'], 'body' => ['required', 'string', 'max:5000'],
            'priority' => ['nullable', Rule::in(TicketPriority::values())],
        ];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $ticket = app(TicketService::class)->create($args, $ctx->user, 'admin');

        return ['message' => "تیکت {$ticket->code} ایجاد شد.", 'id' => $ticket->id, 'code' => $ticket->code,
            'categories' => TicketCategory::where('is_active', true)->get(['id', 'title'])->toArray()];
    }
}
