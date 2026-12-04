<?php

namespace App\Services\Org;

use App\Models\Role;
use App\Services\Core\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleService
{
    public function __construct(protected AuditService $audit) {}

    public function create(array $data, array $permissionIds = []): Role
    {
        return DB::transaction(function () use ($data, $permissionIds) {
            $role = Role::create(collect($data)->only(['name', 'title', 'description'])->all());
            $role->permissions()->sync($permissionIds);

            $this->audit->record('role.created', 'org', $role, [], [
                'name'        => $role->name,
                'title'       => $role->title,
                'permissions' => $role->permissions->pluck('name')->all(),
            ]);

            return $role;
        });
    }

    public function update(Role $role, array $data, array $permissionIds = []): void
    {
        DB::transaction(function () use ($role, $data, $permissionIds) {
            $original = $role->getOriginal();
            $oldPerms = $role->permissions->pluck('name')->all();

            $role->update(collect($data)->only(['name', 'title', 'description'])->all());
            $role->permissions()->sync($permissionIds);

            [$old, $new] = AuditService::diff($role, $original);
            if ($old !== []) {
                $this->audit->record('role.updated', 'org', $role, $old, $new);
            }

            $newPerms = $role->fresh()->permissions->pluck('name')->all();
            if ($oldPerms !== $newPerms) {
                $this->audit->record('role.permissions_changed', 'org', $role,
                    ['permissions' => $oldPerms], ['permissions' => $newPerms]);
            }
        });
    }

    public function delete(Role $role): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages(['role' => 'نقش‌های سیستمی قابل حذف نیستند.']);
        }

        $usersCount = $role->users()->count();
        if ($usersCount > 0) {
            throw ValidationException::withMessages([
                'role' => "این نقش به {$usersCount} کاربر وابسته است؛ ابتدا نقش کاربران را تغییر دهید.",
            ]);
        }

        $perms = $role->permissions->pluck('name')->all();
        $role->permissions()->detach();
        $role->delete();

        $this->audit->record('role.deleted', 'org', $role, [
            'name'        => $role->name,
            'title'       => $role->title,
            'permissions' => $perms,
        ], []);
    }
}
