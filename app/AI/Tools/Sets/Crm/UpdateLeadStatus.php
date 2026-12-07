<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use App\Services\Crm\LeadService;

class UpdateLeadStatus extends ToolDefinition
{
    public string $name = 'update_lead_status';
    public string $title = 'تغییر وضعیت سرنخ';
    public string $description = 'جابه‌جایی سرنخ در قیف فروش (شناسه وضعیت از list_leads). برای وضعیت «ازدست‌رفته» ثبت علت الزامی است.';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.lead.edit'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return [
            'lead_id'   => ['type' => 'integer'],
            'status_id' => ['type' => 'integer'],
            'note'      => ['type' => 'string', 'maxLength' => 1000, 'description' => 'توضیح/علت'],
        ];
    }

    public function required(): array
    {
        return ['lead_id', 'status_id'];
    }

    public function rules(): array
    {
        return ['lead_id' => ['required', 'integer'], 'status_id' => ['required', 'integer', 'exists:lead_statuses,id'], 'note' => ['nullable', 'string', 'max:1000']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $lead = Scopes::leads($ctx->user)->findOrFail($args['lead_id']);
        if (! $ctx->user->can('update', $lead)) {
            throw ToolException::denied('فقط مسئول سرنخ یا مدیر می‌تواند وضعیت آن را تغییر دهد.');
        }
        $from = $lead->status?->title;
        app(LeadService::class)->setStatus($lead, (int) $args['status_id'], $args['note'] ?? null, $ctx->user);
        $lead->refresh();
        audit('lead.status_changed', 'crm', $lead, ['status' => $from], ['status' => $lead->status?->title, 'via' => 'ai']);

        return ['message' => "وضعیت سرنخ {$lead->code} به «{$lead->status?->title}» تغییر کرد."];
    }
}
