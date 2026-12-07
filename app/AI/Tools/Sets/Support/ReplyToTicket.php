<?php

namespace App\AI\Tools\Sets\Support;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\Support\TicketService;
use Illuminate\Support\Str;

/** پاسخ به مشتری — چون مستقیماً برای مشتری ارسال می‌شود، حساس است و تأیید می‌خواهد (یادداشت خصوصی نیز همین مسیر را دارد) */
class ReplyToTicket extends ToolDefinition
{
    public string $name = 'reply_to_ticket';
    public string $title = 'پاسخ به تیکت';
    public string $description = 'ارسال پاسخ به مشتری در تیکت یا ثبت یادداشت خصوصی کارشناس. عملیات حساس: پیش از ارسال، تأیید مدیر لازم است.';
    public string $group = 'support';
    public string|array $permission = ['ai.mcp.access', 'support.ticket.respond'];
    public bool $readOnly = false;
    public bool $sensitive = true;

    public function properties(): array
    {
        return ['ticket_id' => ['type' => 'integer'], 'body' => ['type' => 'string', 'maxLength' => 5000], 'is_private' => ['type' => 'boolean', 'description' => 'یادداشت خصوصی داخلی (برای مشتری نمایش داده نمی‌شود)']];
    }

    public function required(): array
    {
        return ['ticket_id', 'body'];
    }

    public function rules(): array
    {
        return ['ticket_id' => ['required', 'integer'], 'body' => ['required', 'string', 'min:2', 'max:5000'], 'is_private' => ['nullable', 'boolean']];
    }

    protected function ticket(array $args, ToolContext $ctx): Ticket
    {
        $t = ListTickets::scoped($ctx)->findOrFail($args['ticket_id']);
        if (! $ctx->user->can('respond', $t)) {
            throw ToolException::denied();
        }
        if ($t->status === TicketStatus::Closed) {
            throw new ToolException('تیکت بسته‌شده است و پاسخ جدید نمی‌پذیرد.', 'ticket_closed', 'validation_error');
        }

        return $t;
    }

    public function precheck(array $args, ToolContext $ctx): void
    {
        $this->ticket($args, $ctx);
    }

    public function summarize(array $args, ToolContext $ctx): string
    {
        $t = Ticket::find($args['ticket_id']);

        return (! empty($args['is_private']) ? 'ثبت یادداشت خصوصی' : 'ارسال پاسخ به مشتری').' در تیکت '.($t?->code ?? '#'.$args['ticket_id'])
            .' («'.Str::limit((string) $t?->subject, 60).'»): '.Str::limit($args['body'], 300);
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $t = $this->ticket($args, $ctx);
        app(TicketService::class)->reply($t, $ctx->user, $args['body'], (bool) ($args['is_private'] ?? false));

        return ['message' => "پاسخ در تیکت {$t->code} ثبت شد."];
    }
}
