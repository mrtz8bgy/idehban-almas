<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Customer;
use App\Models\Lead;
use App\Services\Crm\ReminderService;

class CreateFollowup extends ToolDefinition
{
    public string $name = 'create_followup';
    public string $title = 'ایجاد یادآور پیگیری';
    public string $description = 'ایجاد یادآور پیگیری برای کاربر فعلی؛ اختیاری متصل به مشتری یا سرنخ.';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.reminder.create'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return [
            'title'       => ['type' => 'string', 'maxLength' => 150],
            'body'        => ['type' => 'string', 'maxLength' => 1000],
            'due_at'      => ['type' => 'string', 'description' => 'زمان میلادی YYYY-MM-DD HH:MM'],
            'customer_id' => ['type' => 'integer'],
            'lead_id'     => ['type' => 'integer'],
        ];
    }

    public function required(): array
    {
        return ['title', 'due_at'];
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'], 'body' => ['nullable', 'string', 'max:1000'],
            'due_at' => ['required', 'date', 'after_or_equal:today'],
            'customer_id' => ['nullable', 'integer', 'prohibits:lead_id'], 'lead_id' => ['nullable', 'integer'],
        ];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $data = ['title' => $args['title'], 'body' => $args['body'] ?? null, 'due_at' => $args['due_at']];
        if (! empty($args['customer_id'])) {
            $c = Scopes::customers($ctx->user)->findOrFail($args['customer_id']);
            $data += ['remindable_type' => Customer::class, 'remindable_id' => $c->id];
        } elseif (! empty($args['lead_id'])) {
            $l = Scopes::leads($ctx->user)->findOrFail($args['lead_id']);
            $data += ['remindable_type' => Lead::class, 'remindable_id' => $l->id];
        }
        $r = app(ReminderService::class)->create($data, $ctx->user);

        return ['message' => 'یادآور برای '.j_datetime($r->due_at).' ثبت شد.', 'id' => $r->id];
    }
}
