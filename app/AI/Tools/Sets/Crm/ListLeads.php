<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Lead;
use App\Models\LeadStatus;

class ListLeads extends ToolDefinition
{
    public string $name = 'list_leads';
    public string $title = 'فهرست سرنخ‌ها';
    public string $description = 'فهرست سرنخ‌های فروش با وضعیت قیف، منبع، احتمال و تاریخ پیگیری. همچنین فهرست وضعیت‌های قیف (برای update_lead_status) را برمی‌گرداند.';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.lead.view'];

    public function properties(): array
    {
        return self::paginationProperties() + [
            'search'    => ['type' => 'string', 'maxLength' => 100],
            'status_id' => ['type' => 'integer'],
            'follow_up_due' => ['type' => 'boolean', 'description' => 'فقط سرنخ‌هایی که موعد پیگیری‌شان رسیده'],
        ];
    }

    public function rules(): array
    {
        return self::paginationRules() + ['search' => ['nullable', 'string', 'max:100'], 'status_id' => ['nullable', 'integer'], 'follow_up_due' => ['nullable', 'boolean']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $s = isset($args['search']) ? '%'.to_en_digits($args['search']).'%' : null;
        $q = Scopes::leads($ctx->user)->with(['status', 'source', 'owner'])->latest('id')
            ->when($s, fn ($qq) => $qq->where(fn ($w) => $w->where('full_name', 'like', $s)->orWhere('mobile', 'like', $s)->orWhere('code', 'like', $s)))
            ->when(isset($args['status_id']), fn ($qq) => $qq->where('status_id', $args['status_id']))
            ->when(! empty($args['follow_up_due']), fn ($qq) => $qq->whereNotNull('follow_up_at')->where('follow_up_at', '<=', now()->endOfDay()));

        $result = $this->paginate($q, $args, fn (Lead $l) => [
            'id' => $l->id, 'code' => $l->code, 'name' => $l->full_name, 'mobile' => $l->mobile, 'email' => $l->email,
            'status' => $l->status?->title, 'source' => $l->source?->title, 'owner' => $l->owner?->fullname,
            'probability' => $l->probability, 'expected_amount' => self::money($l->expected_amount),
            'follow_up_at' => self::date($l->follow_up_at), 'description' => $l->description,
            'converted' => $l->converted_at !== null, 'created_at' => self::date($l->created_at),
        ]);
        $result['statuses'] = LeadStatus::orderBy('sort')->get(['id', 'title', 'is_won', 'is_lost'])->toArray();

        return $result;
    }
}
