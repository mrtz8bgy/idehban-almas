<?php

namespace App\AI\Tools\Sets\Crm;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Services\Crm\CustomerService;

class CreateCustomer extends ToolDefinition
{
    public string $name = 'create_customer';
    public string $title = 'ایجاد پرونده مشتری';
    public string $description = 'ایجاد پرونده مشتری جدید با کنترل تکراری بودن موبایل (CustomerService). مسئول پرونده: کاربر فعلی.';
    public string $group = 'crm';
    public string|array $permission = ['ai.mcp.access', 'crm.customer.create'];
    public bool $readOnly = false;

    public function properties(): array
    {
        return [
            'type'           => ['type' => 'string', 'enum' => ['individual', 'legal'], 'description' => 'حقیقی یا حقوقی'],
            'display_name'   => ['type' => 'string', 'maxLength' => 150],
            'mobile'         => ['type' => 'string', 'pattern' => '^09\\d{9}$', 'description' => 'موبایل ۱۱ رقمی با ۰۹'],
            'email'          => ['type' => 'string', 'format' => 'email'],
            'phone'          => ['type' => 'string', 'maxLength' => 20],
            'city'           => ['type' => 'string', 'maxLength' => 60],
            'business_field' => ['type' => 'string', 'maxLength' => 100],
            'description'    => ['type' => 'string', 'maxLength' => 1000],
        ];
    }

    public function required(): array
    {
        return ['type', 'display_name', 'mobile'];
    }

    public function rules(): array
    {
        return [
            'type'           => ['required', 'in:individual,legal'],
            'display_name'   => ['required', 'string', 'max:150'],
            'mobile'         => ['required', 'regex:/^09\d{9}$/', 'unique:customers,mobile'],
            'email'          => ['nullable', 'email', 'max:190'],
            'phone'          => ['nullable', 'string', 'max:20'],
            'city'           => ['nullable', 'string', 'max:60'],
            'business_field' => ['nullable', 'string', 'max:100'],
            'description'    => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $c = app(CustomerService::class)->create($args + [
            'status' => 'active', 'owner_user_id' => $ctx->user->id, 'acquisition_source' => 'دستیار هوش مصنوعی',
        ], $ctx->user);

        return ['message' => "پرونده مشتری «{$c->display_name}» با کد {$c->code} ایجاد شد.", 'id' => $c->id, 'code' => $c->code];
    }
}
