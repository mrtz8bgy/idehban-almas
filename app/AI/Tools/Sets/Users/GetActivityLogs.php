<?php

namespace App\AI\Tools\Sets\Users;

use App\AI\Security\Redactor;
use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\AuditLog;

class GetActivityLogs extends ToolDefinition
{
    public string $name = 'get_activity_logs';
    public string $title = 'گزارش ممیزی (Audit Log)';
    public string $description = 'رویدادهای ممیزی سامانه (چه کسی، چه زمانی، چه تغییری) با فیلتر ماژول، کاربر و بازه زمانی. مقادیر حساس پوشانده می‌شوند.';
    public string $group = 'users';
    public string|array $permission = ['ai.mcp.access', 'system.audit.view'];

    public function properties(): array
    {
        return self::paginationProperties() + [
            'module'    => ['type' => 'string', 'description' => 'مثلاً crm، catalog، sales، support، ai'],
            'user_id'   => ['type' => 'integer'],
            'action'    => ['type' => 'string', 'maxLength' => 80],
            'from_date' => ['type' => 'string', 'format' => 'date'],
            'to_date'   => ['type' => 'string', 'format' => 'date'],
        ];
    }

    public function rules(): array
    {
        return self::paginationRules() + [
            'module' => ['nullable', 'string', 'max:40'], 'user_id' => ['nullable', 'integer'], 'action' => ['nullable', 'string', 'max:80'],
            'from_date' => ['nullable', 'date'], 'to_date' => ['nullable', 'date'],
        ];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $q = AuditLog::query()->with('user:id,fullname')->latest('id')
            ->when(isset($args['module']), fn ($qq) => $qq->where('module', $args['module']))
            ->when(isset($args['user_id']), fn ($qq) => $qq->where('user_id', $args['user_id']))
            ->when(isset($args['action']), fn ($qq) => $qq->where('action', 'like', $args['action'].'%'))
            ->when(isset($args['from_date']), fn ($qq) => $qq->whereDate('created_at', '>=', $args['from_date']))
            ->when(isset($args['to_date']), fn ($qq) => $qq->whereDate('created_at', '<=', $args['to_date']));

        return $this->paginate($q, $args, fn (AuditLog $a) => [
            'id' => $a->id, 'action' => $a->action, 'module' => $a->module, 'user' => $a->user?->fullname,
            'subject' => $a->auditable_type ? class_basename($a->auditable_type).'#'.$a->auditable_id : null,
            'old' => Redactor::redact($a->old_values), 'new' => Redactor::redact($a->new_values), 'at' => self::date($a->created_at),
        ]);
    }
}
