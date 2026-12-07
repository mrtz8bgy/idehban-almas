<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Services\Crm\CustomerService;

class AddCustomerNote extends ToolDefinition
{
    public string $name = 'add_customer_note';
    public string $title = 'افزودن یادداشت به پرونده مشتری';
    public string $description = 'ثبت یادداشت داخلی در پرونده مشتری (قابل مشاهده برای همکاران؛ یا خصوصی).';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.customer.view'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return ['customer_id' => ['type' => 'integer'], 'body' => ['type' => 'string', 'maxLength' => 2000], 'is_private' => ['type' => 'boolean']];
    }

    public function required(): array
    {
        return ['customer_id', 'body'];
    }

    public function rules(): array
    {
        return ['customer_id' => ['required', 'integer'], 'body' => ['required', 'string', 'max:2000'], 'is_private' => ['nullable', 'boolean']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $c = Scopes::customers($ctx->user)->findOrFail($args['customer_id']);
        $note = app(CustomerService::class)->addNote($c, ['body' => $args['body'].' — (ثبت با دستیار هوش مصنوعی)', 'is_private' => $args['is_private'] ?? false], $ctx->user);
        audit('customer.note_added', 'crm', $c, [], ['note_id' => $note->id, 'via' => 'ai']);

        return ['message' => "یادداشت در پرونده {$c->code} ثبت شد."];
    }
}
