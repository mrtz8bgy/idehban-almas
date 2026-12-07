<?php

namespace App\AI\Tools\Sets\Users;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\Models\Role;

class ListRoles extends ToolDefinition
{
    public string $name = 'list_roles';
    public string $title = 'نقش‌ها و مجوزها';
    public string $description = 'فهرست نقش‌ها با تعداد کاربران و مجوزهای هر نقش (گروه‌بندی بر اساس ماژول). فقط خواندنی؛ تغییر نقش از این مسیر ممکن نیست.';
    public string $group = 'users';
    public string|array $permission = ['ai.mcp.access', 'org.role.view'];

    public function properties(): array
    {
        return ['role' => ['type' => 'string', 'description' => 'نام سیستمی نقش برای دیدن جزئیات مجوزها']];
    }

    public function rules(): array
    {
        return ['role' => ['nullable', 'string', 'max:60']];
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $roles = Role::query()->withCount('users')->with('permissions:id,name,module')
            ->when(isset($args['role']), fn ($q) => $q->where('name', $args['role']))->orderBy('id')->get();

        return ['roles' => $roles->map(fn ($r) => [
            'name' => $r->name, 'title' => $r->title, 'description' => $r->description, 'users_count' => $r->users_count,
            'permissions' => isset($args['role'])
                ? $r->permissions->groupBy('module')->map(fn ($g) => $g->pluck('name')->all())->all()
                : ['count' => $r->permissions->count(), 'modules' => $r->permissions->pluck('module')->unique()->values()->all()],
        ])->all(), 'note' => 'نقش super-admin از طریق قاعده سراسری به همه مجوزها دسترسی دارد.'];
    }
}
