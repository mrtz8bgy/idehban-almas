<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Customer;
use Illuminate\Validation\Rule;

class ListCustomers extends ToolDefinition
{
    public string $name = 'list_customers';
    public string $title = 'فهرست مشتریان';
    public string $description = 'فهرست/جست‌وجوی مشتریان (نام، موبایل، کد) با وضعیت و مسئول پرونده. کارشناسان فقط مشتریان خود را می‌بینند.';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.customer.view'];

    public function properties(): array
    {
        return self::paginationProperties() + [
            'search' => ['type' => 'string', 'maxLength' => 100],
            'status' => ['type' => 'string', 'enum' => ['active', 'inactive', 'blocked']],
        ];
    }

    public function rules(): array
    {
        return self::paginationRules() + ['search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(['active', 'inactive', 'blocked'])]];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $s = isset($args['search']) ? '%'.to_en_digits($args['search']).'%' : null;
        $q = Scopes::customers($ctx->user)->with('owner')->latest('id')
            ->when($s, fn ($qq) => $qq->where(fn ($w) => $w->where('display_name', 'like', $s)->orWhere('mobile', 'like', $s)->orWhere('code', 'like', $s)))
            ->when(isset($args['status']), fn ($qq) => $qq->where('status', $args['status']));

        return $this->paginate($q, $args, fn (Customer $c) => [
            'id'     => $c->id,
            'code'   => $c->code,
            'name'   => $c->display_name,
            'type'   => $c->type,
            'mobile' => $c->mobile,
            'city'   => $c->city,
            'status' => $c->status,
            'owner'  => $c->owner?->fullname,
            'created_at' => self::date($c->created_at),
        ]);
    }
}
