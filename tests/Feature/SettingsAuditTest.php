<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_super_admin_can_update_settings(): void
    {
        $admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->actingAs($admin);

        $this->put(route('admin.settings.update'), [
            'site_name' => 'ایده‌بان الماس آزمایشی',
            'login_max_attempts' => 3,
            'mlm_multi_level_enabled' => 1,
            'attribution_window_days' => 30,
        ])->assertRedirect(route('admin.settings.edit'));

        $row = SystemSetting::where('key', 'site_name')->first();
        $this->assertEquals('ایده‌بان الماس آزمایشی', $row->value);

        $attempts = SystemSetting::where('key', 'login_max_attempts')->first();
        $this->assertEquals('3', $attempts->value);

        $multi = SystemSetting::where('key', 'mlm_multi_level_enabled')->first();
        $this->assertEquals('1', $multi->value);

        // ممیزی تغییر تنظیمات
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated', 'module' => 'system']);
    }

    public function test_finance_manager_cannot_update_settings(): void
    {
        $finance = User::where('mobile', '09120000008')->firstOrFail(); // فقط system.setting.view دارد
        $this->actingAs($finance);

        $this->put(route('admin.settings.update'), ['site_name' => 'هک'])
            ->assertForbidden();
    }

    public function test_job_description_crud_works(): void
    {
        $admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->actingAs($admin);

        $deptId = \App\Models\Department::where('code', 'sales')->value('id');

        $this->post(route('admin.job-descriptions.store'), [
            'title'         => 'کارشناس فروش تلفنی',
            'department_id' => $deptId,
            'body'          => 'تماس‌گیری با سرنخ‌ها و ثبت نتیجه در سامانه.',
            'kpi_measure'   => 'تعداد تماس مؤثر روزانه',
            'schedule_note' => 'روزانه',
            'is_active'     => 1,
        ])->assertRedirect(route('admin.job-descriptions.index'));

        $this->assertDatabaseHas('job_descriptions', ['title' => 'کارشناس فروش تلفنی']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'job_description.created']);
    }

    public function test_job_assignment_crud_works(): void
    {
        $admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->actingAs($admin);

        $deptId = \App\Models\Department::where('code', 'sales')->value('id');
        $jd = \App\Models\JobDescription::create([
            'title' => 'وظیفه تستی', 'department_id' => $deptId,
            'body' => 'شرح تست', 'is_active' => true,
        ]);
        $agent = User::where('mobile', '09120000002')->firstOrFail();
        $manager = User::where('mobile', '09120000001')->firstOrFail();

        $this->post(route('admin.job-assignments.store'), [
            'job_description_id' => $jd->id,
            'user_id'            => $agent->id,
            'supervisor_id'      => $manager->id,
            'started_at'         => now()->toDateString(),
            'status'             => 'active',
        ])->assertRedirect(route('admin.job-assignments.index'));

        $this->assertDatabaseHas('job_assignments', ['user_id' => $agent->id, 'status' => 'active']);
    }

    public function test_search_finds_users_for_admin(): void
    {
        $admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('admin.search', ['q' => 'نمونه']))
            ->assertOk()
            ->assertSee('نمونه');
    }
}
