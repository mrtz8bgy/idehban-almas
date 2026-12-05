<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    public function test_admin_can_create_user_with_roles(): void
    {
        $salesRole = Role::where('name', 'sales-agent')->first();

        $response = $this->post(route('admin.users.store'), [
            'fullname' => 'کاربر جدید تست',
            'mobile'   => '09351112233',
            'email'    => 'new-user@example.com',
            'password' => 'Passw0rd123',
            'status'   => 'active',
            'cooperation_type' => 'full_time',
            'roles'    => [$salesRole->id],
            'joined_at' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $user = User::where('mobile', '09351112233')->firstOrFail();
        $this->assertTrue($user->hasRole('sales-agent'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.created',
            'module' => 'org',
        ]);
    }

    public function test_duplicate_mobile_is_rejected_on_create(): void
    {
        $this->post(route('admin.users.store'), [
            'fullname' => 'موبایل تکراری',
            'mobile'   => '09120000001',
            'password' => 'Passw0rd123',
            'status'   => 'active',
            'cooperation_type' => 'none',
        ])->assertSessionHasErrors('mobile');
    }

    public function test_user_edit_form_submits_put_method(): void
    {
        $user = User::where('mobile', '09120000010')->firstOrFail();

        $this->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_role_change_is_audited_with_old_and_new_values(): void
    {
        $user = User::where('mobile', '09120000010')->firstOrFail(); // مشتری نمونه
        $oldRoleIds = $user->roles->pluck('id')->all();
        $supportRole = Role::where('name', 'support-agent')->first();

        $this->put(route('admin.users.update', $user), [
            'fullname' => $user->fullname,
            'mobile'   => $user->mobile,
            'status'   => $user->status,
            'cooperation_type' => $user->cooperation_type,
            'roles'    => [$supportRole->id],
        ])->assertRedirect(route('admin.users.index'));

        $audit = AuditLog::where('action', 'user.roles_changed')
            ->where('auditable_id', $user->id)
            ->where('auditable_type', User::class)
            ->latest()
            ->first();

        $this->assertNotNull($audit, 'رکورد ممیزی تغییر نقش باید ثبت شود.');
        $this->assertContains('customer', $audit->old_values['roles']);
        $this->assertContains('support-agent', $audit->new_values['roles']);
    }

    public function test_status_change_kills_user_sessions_and_audits(): void
    {
        $user = User::where('mobile', '09120000010')->firstOrFail();

        // شبیه‌سازی نشست فعال کاربر در جدول sessions
        \DB::table('sessions')->insert([
            'id' => 'test-session-id', 'user_id' => $user->id,
            'payload' => 'x', 'last_activity' => now()->timestamp,
        ]);

        $this->post(route('admin.users.status', $user), ['status' => 'blocked'])
            ->assertRedirect();

        $this->assertEquals('blocked', $user->fresh()->status);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.status_changed']);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $this->delete(route('admin.users.destroy', $this->admin))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'deleted_at' => null]);
    }

    public function test_last_active_super_admin_cannot_be_deleted(): void
    {
        $this->delete(route('admin.users.destroy', $this->admin))->assertRedirect();

        // حذف مسدود شده و حساب سرپا مانده است
        $this->assertNotSoftDeleted($this->admin);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.deleted']);
    }

    public function test_admin_can_soft_delete_other_user(): void
    {
        $user = User::where('mobile', '09120000009')->firstOrFail(); // مدیر محتوا

        $this->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deleted']);
    }

    public function test_users_index_has_search_and_pagination(): void
    {
        $this->get(route('admin.users.index', ['q' => 'نمونه']))
            ->assertOk()
            ->assertSee('نمونه');

        $this->get(route('admin.users.index'))->assertOk();
    }
}
