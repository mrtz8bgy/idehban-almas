<?php

namespace App\AI\Tools\Sets\Users;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\User;

/** فهرست کاربران — بدون رمز عبور، توکن یا اطلاعات بانکی */
class ListUsers extends ToolDefinition
{
    public string $name = 'list_users';
    public string $title = 'فهرست کاربران';
    public string $description = 'فهرست کاربران سامانه با نقش‌ها، واحد سازمانی و وضعیت (بدون هیچ اطلاعات محرمانه).';
    public string $group = 'users';
    public string|array $permission = ['ai.mcp.access', 'org.user.view'];

    public function properties(): array
    {
        return self::paginationProperties() + ['search' => ['type' => 'string', 'maxLength' => 100], 'role' => ['type' => 'string', 'description' => 'نام سیستمی نقش']];
    }

    public function rules(): array
    {
        return self::paginationRules() + ['search' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', 'string', 'max:60']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $s = isset($args['search']) ? '%'.to_en_digits($args['search']).'%' : null;
        $q = User::query()->with(['roles:id,name,title', 'department:id,title'])->orderBy('id')
            ->when($s, fn ($qq) => $qq->where(fn ($w) => $w->where('fullname', 'like', $s)->orWhere('mobile', 'like', $s)->orWhere('email', 'like', $s)))
            ->when(isset($args['role']), fn ($qq) => $qq->whereHas('roles', fn ($r) => $r->where('name', $args['role'])));

        return $this->paginate($q, $args, fn (User $u) => [
            'id' => $u->id, 'fullname' => $u->fullname, 'mobile' => $u->mobile, 'email' => $u->email, 'status' => $u->status,
            'roles' => $u->roles->map(fn ($r) => ['name' => $r->name, 'title' => $r->title])->all(),
            'department' => $u->department?->title, 'last_login_at' => self::date($u->last_login_at ?? null),
        ]);
    }
}
