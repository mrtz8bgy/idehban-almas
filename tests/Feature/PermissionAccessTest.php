<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * تست دسترسی: کاربر بدون مجوز باید ۴۰۳ بگیرد؛ مدیر کل ۲۰۰.
 */
class PermissionAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** ۱۰ مسیر نمونه مدیریتی — معیار پذیرش شماره ۳ فاز ۱ */
    protected function adminRoutes(): array
    {
        return [
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.roles.index'),
            route('admin.roles.create'),
            route('admin.permissions.index'),
            route('admin.departments.index'),
            route('admin.departments.create'),
            route('admin.job-descriptions.index'),
            route('admin.job-descriptions.create'),
            route('admin.audit.index'),
        ];
    }

    protected function userWithoutPermissions(): User
    {
        $role = Role::create(['name' => 'no_access_test', 'title' => 'بدون دسترسی تست']);
        $user = User::create([
            'fullname' => 'کاربر بدون مجوز',
            'mobile'   => '09350000001',
            'password' => 'Passw0rd123',
            'status'   => 'active',
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_user_without_permission_gets_403_on_admin_routes(): void
    {
        $user = $this->userWithoutPermissions();
        $this->actingAs($user);

        foreach ($this->adminRoutes() as $route) {
            $this->get($route)->assertForbidden();
        }
    }

    public function test_super_admin_gets_200_on_admin_routes(): void
    {
        $admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->actingAs($admin);

        foreach ($this->adminRoutes() as $route) {
            $this->get($route)->assertOk();
        }
    }

    public function test_sales_agent_gets_403_on_org_user_routes(): void
    {
        $agent = User::where('mobile', '09120000002')->firstOrFail();
        $this->actingAs($agent);

        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.roles.index'))->assertForbidden();
        $this->get(route('admin.settings.edit'))->assertForbidden();
    }

    public function test_direct_http_request_with_role_change_id_is_blocked(): void
    {
        // کارشناس فروش تلاش می‌کند مستقیم کاربر جدید بسازد
        $agent = User::where('mobile', '09120000002')->firstOrFail();
        $this->actingAs($agent);

        $this->post(route('admin.users.store'), [
            'fullname' => 'هکر تستی',
            'mobile'   => '09350000009',
            'password' => 'Passw0rd123',
            'status'   => 'active',
            'cooperation_type' => 'none',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['mobile' => '09350000009']);
    }
}
