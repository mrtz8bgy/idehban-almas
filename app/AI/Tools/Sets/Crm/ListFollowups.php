<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Reminder;
use Illuminate\Validation\Rule;

class ListFollowups extends ToolDefinition
{
    public string $name = 'list_followups';
    public string $title = 'یادآورهای من';
    public string $description = 'یادآورهای پیگیری کاربر فعلی (در انتظار، انجام‌شده یا لغوشده)؛ پیش‌فرض: در انتظار.';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.reminder.view'];

    public function properties(): array
    {
        return self::paginationProperties() + ['status' => ['type' => 'string', 'enum' => ['pending', 'done', 'canceled']]];
    }

    public function rules(): array
    {
        return self::paginationRules() + ['status' => ['nullable', Rule::in(['pending', 'done', 'canceled'])]];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $q = Reminder::where('user_id', $ctx->user->id)->where('status', $args['status'] ?? 'pending')->orderBy('due_at');

        return $this->paginate($q, $args, fn (Reminder $r) => [
            'id' => $r->id, 'title' => $r->title, 'body' => $r->body, 'status' => self::status($r->status),
            'due_at' => self::date($r->due_at), 'overdue' => $r->due_at?->isPast() && (($r->status->value ?? $r->status) === 'pending'),
            'related' => $r->remindable_type ? class_basename($r->remindable_type).'#'.$r->remindable_id : null,
        ]);
    }
}
