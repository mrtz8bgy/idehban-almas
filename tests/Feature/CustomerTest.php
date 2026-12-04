<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $agent;      // کارشناس فروش — فقط پرونده‌های خودش
    protected User $otherAgent; // کارشناس فروش دوم

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->agent = User::where('mobile', '09120000002')->firstOrFail();   // sales-agent
        $this->otherAgent = User::firstOrCreate(
            ['mobile' => '09350111222'],
            ['fullname' => 'کارشناس دوم', 'password' => 'Passw0rd123', 'status' => 'active'],
        );
        $agentRole = \App\Models\Role::where('name', 'sales-agent')->first();
        $this->otherAgent->roles()->sync([$agentRole->id]);
    }

    protected function validData(array $overrides = []): array
    {
        return array_merge([
            'type'         => 'individual',
            'display_name' => 'شرکت تستی الفبا',
            'mobile'       => '09351110000',
            'status'       => 'active',
        ], $overrides);
    }

    /* ---------------- CRUD ---------------- */

    public function test_admin_can_create_customer_with_auto_code(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.customers.store'), $this->validData());
        $response->assertRedirect();

        $customer = Customer::where('mobile', '09351110000')->firstOrFail();
        $this->assertMatchesRegularExpression('/^CUST-\d{4}-\d{4}$/', $customer->code);
        $this->assertEquals($this->admin->id, $customer->owner_user_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.created', 'module' => 'crm']);
    }

    public function test_duplicate_mobile_is_rejected(): void
    {
        $this->actingAs($this->admin);
        Customer::create($this->validData() + ['code' => 'CUST-2026-9001', 'owner_user_id' => $this->admin->id]);

        $this->post(route('admin.customers.store'), $this->validData(['display_name' => 'دومی']))
            ->assertSessionHasErrors('mobile');

        $this->assertEquals(1, Customer::where('mobile', '09351110000')->count());
    }

    public function test_admin_can_update_customer_and_change_is_audited(): void
    {
        $this->actingAs($this->admin);
        $customer = Customer::create($this->validData() + ['code' => 'CUST-2026-9002', 'owner_user_id' => $this->admin->id]);

        $this->put(route('admin.customers.update', $customer), $this->validData([
            'display_name' => 'نام ویرایش‌شده',
            'city'         => 'تهران',
        ]) + ['_token' => 'x'])->assertRedirect();

        $this->assertEquals('نام ویرایش‌شده', $customer->fresh()->display_name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.updated']);
    }

    public function test_customer_can_be_soft_deleted_and_audited(): void
    {
        $this->actingAs($this->admin);
        $customer = Customer::create($this->validData() + ['code' => 'CUST-2026-9003', 'owner_user_id' => $this->admin->id]);

        $this->delete(route('admin.customers.destroy', $customer))->assertRedirect();
        $this->assertSoftDeleted($customer);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.deleted']);
    }

    /* ---------------- محدوده افقی (IDOR) ---------------- */

    public function test_sales_agent_sees_only_own_customers_in_index(): void
    {
        Customer::create(['code' => 'CUST-2026-9010', 'mobile' => '09351110001', 'display_name' => 'مال خود', 'owner_user_id' => $this->agent->id]);
        Customer::create(['code' => 'CUST-2026-9011', 'mobile' => '09351110002', 'display_name' => 'مال دیگری', 'owner_user_id' => $this->otherAgent->id]);

        $this->actingAs($this->agent);
        $response = $this->get(route('admin.customers.index'));
        $response->assertOk();
        $this->assertStringContainsString('مال خود', $response->getContent());
        $this->assertStringNotContainsString('مال دیگری', $response->getContent());
    }

    public function test_sales_agent_cannot_view_others_customer_by_url(): void
    {
        $otherCustomer = Customer::create(['code' => 'CUST-2026-9012', 'mobile' => '09351110003', 'display_name' => 'پرونده دیگر', 'owner_user_id' => $this->otherAgent->id]);

        $this->actingAs($this->agent);
        $this->get(route('admin.customers.show', $otherCustomer))->assertForbidden();
        $this->get(route('admin.customers.edit', $otherCustomer))->assertForbidden();
        $this->put(route('admin.customers.update', $otherCustomer), $this->validData())->assertForbidden();
        $this->delete(route('admin.customers.destroy', $otherCustomer))->assertForbidden();
    }

    public function test_sales_manager_with_view_all_sees_everything(): void
    {
        Customer::create(['code' => 'CUST-2026-9013', 'mobile' => '09351110004', 'display_name' => 'مال کارشناس', 'owner_user_id' => $this->agent->id]);

        $manager = User::where('mobile', '09120000001')->firstOrFail(); // sales-manager → crm.*
        $this->actingAs($manager);

        $this->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('مال کارشناس');
    }

    /* ---------------- انتقال مالکیت ---------------- */

    public function test_ownership_transfer_requires_permission_and_is_audited(): void
    {
        $customer = Customer::create(['code' => 'CUST-2026-9020', 'mobile' => '09351110005', 'display_name' => 'انتقالی', 'owner_user_id' => $this->agent->id]);

        // کارشناس بدون مجوز transfer
        $this->actingAs($this->agent);
        $this->post(route('admin.customers.transfer', $customer), ['owner_user_id' => $this->otherAgent->id])
            ->assertForbidden();

        // مدیر کل دارای مجوز
        $this->actingAs($this->admin);
        $this->post(route('admin.customers.transfer', $customer), ['owner_user_id' => $this->otherAgent->id])
            ->assertRedirect();

        $this->assertEquals($this->otherAgent->id, $customer->fresh()->owner_user_id);
        $audit = AuditLog::where('action', 'customer.transfer')->latest()->first();
        $this->assertNotNull($audit);
        $this->assertEquals($this->agent->id, $audit->old_values['owner_id']);
        $this->assertEquals($this->otherAgent->id, $audit->new_values['owner_id']);
    }

    /* ---------------- تماس‌ها، یادداشت‌ها، فعالیت‌ها ---------------- */

    public function test_contact_note_and_activity_can_be_added(): void
    {
        $this->actingAs($this->admin);
        $customer = Customer::create($this->validData() + ['code' => 'CUST-2026-9030', 'owner_user_id' => $this->admin->id]);

        $this->post(route('admin.customers.contacts.store', $customer), [
            'full_name' => 'مخاطب اصلی',
            'mobile'    => '09352220001',
            'is_primary' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('customer_contacts', ['customer_id' => $customer->id, 'full_name' => 'مخاطب اصلی']);

        $this->post(route('admin.customers.notes.store', $customer), ['body' => 'مذاکره اولیه مثبت بود.'])->assertRedirect();
        $this->assertDatabaseHas('customer_notes', ['body' => 'مذاکره اولیه مثبت بود.']);

        $this->post(route('admin.customers.activities.store', $customer), [
            'type'              => 'call',
            'title'             => 'تماس معرفی خدمات',
            'occurred_at'       => now()->format('Y-m-d\TH:i'),
            'next_follow_up_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $this->assertDatabaseHas('customer_activities', ['customer_id' => $customer->id, 'title' => 'تماس معرفی خدمات']);
    }

    public function test_future_activity_occurrence_is_rejected(): void
    {
        $this->actingAs($this->admin);
        $customer = Customer::create($this->validData() + ['code' => 'CUST-2026-9031', 'owner_user_id' => $this->admin->id]);

        $this->post(route('admin.customers.activities.store', $customer), [
            'type'        => 'call',
            'title'       => 'فعالیت از آینده!',
            'occurred_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('occurred_at');
    }

    public function test_customer_show_page_renders_with_tabs(): void
    {
        $this->actingAs($this->admin);
        $customer = Customer::create($this->validData() + ['code' => 'CUST-2026-9032', 'owner_user_id' => $this->admin->id]);

        $this->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('اطلاعات پرونده')
            ->assertSee('فعالیت‌ها و تماس‌ها')
            ->assertSee($customer->code);
    }
}
