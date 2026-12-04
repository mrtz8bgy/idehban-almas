<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_admin_can_create_role_with_permissions(): void
    {
        $permIds = Permission::whereIn('name', ['crm.customer.view', 'crm.customer.create'])->pluck('id')->all();

        $response = $this->post(route('admin.roles.store'), [
            'name'        => 'regional_sales_test',
            'title'       => 'فروش منطقه‌ای تست',
            'description' => 'نقش تستی',
            'permissions' => $permIds,
        ]);

        $response->assertRedirect(route('admin.roles.index'));

        $role = Role::where('name', 'regional_sales_test')->firstOrFail();
        $this->assertCount(2, $role->permissions);
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.created']);
    }

    public function test_invalid_role_name_format_is_rejected(): void
    {
        $this->post(route('admin.roles.store'), [
            'name'  => 'Invalid Name!',
            'title' => 'نام اشتباه',
        ])->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_role_permissions_and_it_is_audited(): void
    {
        $role = Role::where('name', 'sales-agent')->firstOrFail();
        $before = $role->permissions->count();

        $newIds = Permission::whereIn('name', ['crm.customer.view'])->pluck('id')->all();

        $this->put(route('admin.roles.update', $role), [
            'name'        => $role->name,
            'title'       => $role->title,
            'permissions' => $newIds,
        ])->assertRedirect(route('admin.roles.index'));

        $this->assertCount(1, $role->fresh()->permissions);
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.permissions_changed']);
        $this->assertGreaterThan(1, $before);
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $role = Role::where('name', 'marketer')->firstOrFail();

        $this->delete(route('admin.roles.destroy', $role))->assertRedirect();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_role_with_users_cannot_be_deleted(): void
    {
        $role = Role::where('name', 'content-manager')->firstOrFail();
        $usersCount = $role->users()->count();
        $this->assertGreaterThan(0, $usersCount);

        $this->delete(route('admin.roles.destroy', $role))->assertRedirect();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_unused_custom_role_can_be_deleted(): void
    {
        $role = Role::create(['name' => 'to_delete_test', 'title' => 'نقش حذف‌شدنی']);

        $this->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($role);
    }
}
