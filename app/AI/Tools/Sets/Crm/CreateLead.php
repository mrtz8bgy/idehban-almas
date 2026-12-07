<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Services\Crm\LeadService;

class CreateLead extends ToolDefinition
{
    public string $name = 'create_lead';
    public string $title = 'ثبت سرنخ';
    public string $description = 'ثبت سرنخ فروش جدید در CRM (LeadService) با مسئول = کاربر فعلی.';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.lead.create'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return [
            'full_name'       => ['type' => 'string', 'maxLength' => 150],
            'mobile'          => ['type' => 'string', 'pattern' => '^09\\d{9}$'],
            'email'           => ['type' => 'string', 'format' => 'email'],
            'description'     => ['type' => 'string', 'maxLength' => 1000],
            'source_id'       => ['type' => 'integer'],
            'expected_amount_toman' => ['type' => 'integer', 'minimum' => 0],
            'probability'     => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
            'follow_up_at'    => ['type' => 'string', 'format' => 'date', 'description' => 'تاریخ میلادی پیگیری YYYY-MM-DD'],
        ];
    }

    public function required(): array
    {
        return ['full_name', 'mobile'];
    }

    public function rules(): array
    {
        return [
            'full_name'   => ['required', 'string', 'max:150'],
            'mobile'      => ['required', 'regex:/^09\d{9}$/'],
            'email'       => ['nullable', 'email', 'max:190'],
            'description' => ['nullable', 'string', 'max:1000'],
            'source_id'   => ['nullable', 'exists:lead_sources,id'],
            'expected_amount_toman' => ['nullable', 'integer', 'min:0'],
            'probability' => ['nullable', 'integer', 'min:0', 'max:100'],
            'follow_up_at' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        if (isset($args['expected_amount_toman'])) {
            $args['expected_amount'] = toman_to_rial($args['expected_amount_toman']);
        }
        unset($args['expected_amount_toman']);

        $lead = app(LeadService::class)->create($args + ['owner_user_id' => $ctx->user->id], $ctx->user);
        audit('lead.created', 'crm', $lead, [], ['code' => $lead->code, 'via' => 'ai']);

        return ['message' => "سرنخ «{$lead->full_name}» با کد {$lead->code} ثبت شد.", 'id' => $lead->id, 'code' => $lead->code];
    }
}
