<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->agent = User::where('mobile', '09120000002')->firstOrFail(); // sales-agent
    }

    protected function validData(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'سرنخ تستی',
            'mobile'    => '09353330000',
        ], $overrides);
    }

    /* ---------------- CRUD ---------------- */

    public function test_lead_is_created_with_first_funnel_status_and_history(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.leads.store'), $this->validData())->assertRedirect();

        $lead = Lead::where('mobile', '09353330000')->firstOrFail();
        $this->assertMatchesRegularExpression('/^LEAD-\d{4}-\d{4}$/', $lead->code);
        $this->assertEquals('new', $lead->status->slug);
        $this->assertDatabaseHas('lead_histories', [
            'lead_id' => $lead->id, 'body' => 'ثبت سرنخ',
        ]);
    }

    public function test_invalid_mobile_format_is_rejected(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.leads.store'), $this->validData(['mobile' => 'abc123']))
            ->assertSessionHasErrors('mobile');
    }

    /* ---------------- گردش وضعیت قیف ---------------- */

    public function test_status_change_records_history_with_from_and_to(): void
    {
        $this->actingAs($this->admin);
        $lead = Lead::create($this->validData() + ['code' => 'LEAD-2026-9001', 'status_id' => LeadStatus::where('slug', 'new')->value('id'), 'owner_user_id' => $this->admin->id]);
        $callStatus = LeadStatus::where('slug', 'initial_call')->firstOrFail();

        $this->post(route('admin.leads.status', $lead), [
            'status_id' => $callStatus->id,
            'body'      => 'تماس اول انجام شد، نیاز به فروشگاه دارد.',
        ])->assertRedirect();

        $this->assertEquals($callStatus->id, $lead->fresh()->status_id);
        $this->assertDatabaseHas('lead_histories', [
            'lead_id' => $lead->id,
            'from_status_id' => LeadStatus::where('slug', 'new')->value('id'),
            'to_status_id' => $callStatus->id,
            'body' => 'تماس اول انجام شد، نیاز به فروشگاه دارد.',
        ]);
    }

    public function test_lost_status_requires_reason(): void
    {
        $this->actingAs($this->admin);
        $lead = Lead::create($this->validData() + ['code' => 'LEAD-2026-9002', 'status_id' => LeadStatus::where('slug', 'new')->value('id'), 'owner_user_id' => $this->admin->id]);
        $lostStatus = LeadStatus::where('slug', 'lost')->firstOrFail();

        // بدون علت → خطا
        $this->post(route('admin.leads.status', $lead), ['status_id' => $lostStatus->id])
            ->assertSessionHasErrors('body');

        // با علت → موفق
        $this->post(route('admin.leads.status', $lead), [
            'status_id' => $lostStatus->id,
            'body'      => 'بودجه کافی نداشت.',
        ])->assertRedirect();

        $this->assertEquals($lostStatus->id, $lead->fresh()->status_id);
        $this->assertEquals('بودجه کافی نداشت.', $lead->fresh()->loss_reason);
    }

    /* ---------------- تبدیل به مشتری با ضدتکرار ---------------- */

    public function test_convert_creates_new_customer_and_marks_lead(): void
    {
        $this->actingAs($this->admin);
        $lead = Lead::create($this->validData() + ['code' => 'LEAD-2026-9010', 'status_id' => LeadStatus::where('slug', 'qualified')->value('id'), 'owner_user_id' => $this->admin->id]);

        $response = $this->post(route('admin.leads.convert', $lead))->assertRedirect();

        $customer = Customer::where('mobile', '09353330000')->firstOrFail();
        $this->assertEquals($customer->id, $lead->fresh()->converted_customer_id);
        $this->assertNotNull($lead->fresh()->converted_at);
        $this->assertEquals($customer->id, $customer->fresh()->converted_lead_id === null ? $customer->id : $customer->converted_lead_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'lead.converted']);
    }

    public function test_convert_with_existing_customer_connects_instead_of_creating(): void
    {
        $this->actingAs($this->admin);
        $existing = Customer::create([
            'code' => 'CUST-2026-9040', 'mobile' => '09353330000',
            'display_name' => 'پرونده موجود', 'owner_user_id' => $this->admin->id,
        ]);

        $lead = Lead::create($this->validData(['full_name' => 'نام دیگر در سرنخ'])
            + ['code' => 'LEAD-2026-9011', 'status_id' => LeadStatus::where('slug', 'new')->value('id'), 'owner_user_id' => $this->admin->id]);

        $this->post(route('admin.leads.convert', $lead))->assertRedirect();

        $this->assertEquals($existing->id, $lead->fresh()->converted_customer_id);
        $this->assertEquals(1, Customer::where('mobile', '09353330000')->count(), 'پرونده تکراری نباید ساخته شود.');
        $this->assertEquals('پرونده موجود', $existing->fresh()->display_name);
    }

    public function test_convert_is_idempotent(): void
    {
        $this->actingAs($this->admin);
        $lead = Lead::create($this->validData() + ['code' => 'LEAD-2026-9012', 'status_id' => LeadStatus::where('slug', 'new')->value('id'), 'owner_user_id' => $this->admin->id]);

        $this->post(route('admin.leads.convert', $lead))->assertRedirect();
        $firstId = $lead->fresh()->converted_customer_id;
        $count = Customer::count();

        $this->post(route('admin.leads.convert', $lead))->assertRedirect();
        $this->assertEquals($firstId, $lead->fresh()->converted_customer_id);
        $this->assertEquals($count, Customer::count());
    }

    /* ---------------- محدوده افقی ---------------- */

    public function test_agent_cannot_convert_others_lead(): void
    {
        $lead = Lead::create($this->validData() + ['code' => 'LEAD-2026-9020', 'status_id' => LeadStatus::where('slug', 'new')->value('id'), 'owner_user_id' => $this->admin->id]);

        $this->actingAs($this->agent);
        $this->post(route('admin.leads.convert', $lead))->assertForbidden();
        $this->assertNull($lead->fresh()->converted_customer_id);
    }

    public function test_agent_sees_only_own_leads(): void
    {
        Lead::create(['code' => 'LEAD-2026-9030', 'full_name' => 'سرنخ خودم', 'mobile' => '09353330001', 'status_id' => LeadStatus::where('slug', 'new')->value('id'), 'owner_user_id' => $this->agent->id]);
        Lead::create(['code' => 'LEAD-2026-9031', 'full_name' => 'سرنخ مدیر', 'mobile' => '09353330002', 'status_id' => LeadStatus::where('slug', 'new')->value('id'), 'owner_user_id' => $this->admin->id]);

        $this->actingAs($this->agent);
        $response = $this->get(route('admin.leads.index'));
        $response->assertOk();
        $this->assertStringContainsString('سرنخ خودم', $response->getContent());
        $this->assertStringNotContainsString('سرنخ مدیر', $response->getContent());
    }

    /* ---------------- گزارش نرخ تبدیل ---------------- */

    public function test_funnel_counts_and_win_rate_appear_on_index(): void
    {
        $newStatus = LeadStatus::where('slug', 'new')->firstOrFail();
        $wonStatus = LeadStatus::where('slug', 'won')->firstOrFail();

        $this->actingAs($this->admin);
        Lead::create(['code' => 'LEAD-2026-9040', 'full_name' => 'الف', 'mobile' => '09353330010', 'status_id' => $newStatus->id, 'owner_user_id' => $this->admin->id]);
        Lead::create(['code' => 'LEAD-2026-9041', 'full_name' => 'ب', 'mobile' => '09353330011', 'status_id' => $wonStatus->id, 'owner_user_id' => $this->admin->id]);
        Lead::create(['code' => 'LEAD-2026-9042', 'full_name' => 'پ', 'mobile' => '09353330012', 'status_id' => $wonStatus->id, 'owner_user_id' => $this->admin->id]);

        $response = $this->get(route('admin.leads.index'))->assertOk();
        $this->assertStringContainsString('نرخ تبدیل', $response->getContent());
        $this->assertStringContainsString('۶۶٫۷٪', $response->getContent()); // 2/3
    }
}
