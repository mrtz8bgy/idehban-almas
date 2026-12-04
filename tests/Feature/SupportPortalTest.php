<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Requirement;
use App\Models\Role;
use App\Models\SlaRule;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketMessage;
use App\Models\User;
use App\Notifications\SlaWarningNotification;
use App\Services\Support\RequirementService;
use App\Services\Support\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SupportPortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $supportManager;
    protected User $supportAgent;
    protected User $techManager;
    protected User $customerUser;   // کاربر متصل به پرونده CUST-1405-0001
    protected Customer $customer;
    protected Customer $customerB;  // پرونده دوم برای تست افقی
    protected User $customerUserB;
    protected TicketCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin          = User::where('mobile', '09120000000')->firstOrFail();
        $this->supportManager = User::where('mobile', '09120000005')->firstOrFail();
        $this->supportAgent   = User::where('mobile', '09120000006')->firstOrFail();
        $this->techManager    = User::where('mobile', '09120000007')->firstOrFail();
        $this->customerUser   = User::where('mobile', '09120000010')->firstOrFail();
        // پرونده متصل به حساب پنل + یک سفارش واقعی برای داشبورد
        $this->customer = Customer::firstOrCreate(['mobile' => '09351110010'], [
            'code'         => 'CUST-1405-0100',
            'type'         => 'individual',
            'display_name' => 'مشتری نمونه پنل',
            'status'       => 'active',
            'owner_user_id' => 1,
        ]);
        $this->customer->forceFill(['user_id' => $this->customerUser->id])->save();
        app(\App\Services\Sales\OrderService::class)->createFromPublicSite([
            'full_name' => $this->customer->display_name,
            'mobile'    => $this->customer->mobile,
        ], \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail(), 1);

        // پرونده دوم — مشتری دیگر
        $this->customerUserB = User::firstOrCreate(['mobile' => '09120000099'], [
            'fullname' => 'مشتری دوم', 'password' => 'User@1405', 'status' => 'active', 'joined_at' => now(),
        ]);
        $customerRole = Role::where('name', 'customer')->first();
        $this->customerUserB->roles()->syncWithoutDetaching([$customerRole->id]);
        $this->customerB = Customer::firstOrCreate(['mobile' => '09361110999'], [
            'code' => 'CUST-1405-0099', 'type' => 'individual', 'display_name' => 'پرونده دوم',
            'status' => 'active', 'owner_user_id' => 1, 'user_id' => $this->customerUserB->id,
        ]);

        $this->category = TicketCategory::where('title', 'سایت پایین آمده')->firstOrFail(); // critical
    }

    /* ==================== پنل مشتری ==================== */

    public function test_portal_dashboard_shows_customer_own_data(): void
    {
        $this->actingAs($this->customerUser)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee($this->customer->code);
    }

    public function test_portal_requires_customer_profile_link(): void
    {
        // کاربر پشتیبانی مجوز پورتال ندارد
        $this->actingAs($this->supportAgent)
            ->get(route('portal.dashboard'))
            ->assertForbidden();
    }

    public function test_customer_cannot_open_admin_tickets_list(): void
    {
        $this->actingAs($this->customerUser)
            ->get(route('admin.tickets.index'))
            ->assertForbidden();
    }

    /* ==================== ایجاد تیکت و SLA ==================== */

    public function test_customer_creates_ticket_with_sla_from_rule(): void
    {
        $before = now();
        $response = $this->actingAs($this->customerUser)
            ->post(route('portal.tickets.store'), [
                'category_id' => $this->category->id,
                'subject'     => 'سایت بالا نمی‌آید',
                'body'        => 'از صبح سایت خطای ۵۰۰ می‌دهد.',
            ]);

        $response->assertRedirect();
        $ticket = Ticket::where('customer_id', $this->customer->id)->firstOrFail();

        $this->assertMatchesRegularExpression('/^TT-\d{4}-\d{4}$/', $ticket->code);
        $this->assertEquals('new', $ticket->status->value);
        $this->assertEquals('critical', $ticket->priority->value); // پیش‌فرض دسته

        // SLA طبق قاعده بحرانی: پاسخ ۶۰ دقیقه، حل ۲۴۰ دقیقه
        $rule = SlaRule::where('priority', 'critical')->firstOrFail();
        $this->assertEqualsWithDelta($rule->first_response_minutes, $before->diffInMinutes($ticket->sla_first_response_due), 1);
        $this->assertEqualsWithDelta($rule->resolve_minutes, $before->diffInMinutes($ticket->sla_resolve_due), 1);

        // پیام اولیه و تاریخچه
        $this->assertEquals(1, TicketMessage::where('ticket_id', $ticket->id)->count());
        $this->assertDatabaseHas('ticket_status_histories', ['ticket_id' => $ticket->id, 'to_status' => 'new']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ticket.created']);
    }

    public function test_second_customer_cannot_view_first_customer_ticket(): void
    {
        $ticket = app(TicketService::class)->create([
            'category_id' => $this->category->id,
            'subject'     => 'تیکت پرونده اول',
            'body'        => 'متن',
        ], $this->customerUser, 'panel');

        $this->actingAs($this->customerUserB)
            ->get(route('portal.tickets.show', $ticket))
            ->assertForbidden(); // محدوده افقی
    }

    /* ==================== پاسخ و ماشین وضعیت ==================== */

    public function test_staff_reply_sets_first_response_and_customer_reply_returns_to_progress(): void
    {
        $ticket = app(TicketService::class)->create([
            'category_id' => $this->category->id,
            'subject'     => 'چرخه کامل',
            'body'        => 'متن',
        ], $this->customerUser, 'panel');

        // گذار نامعتبر: new → closed مستقیم مسدود
        $this->actingAs($this->supportManager)
            ->post(route('admin.tickets.status', $ticket), ['status' => 'closed'])
            ->assertSessionHasErrors('status');

        // تخصیص → assigned
        $this->actingAs($this->supportManager)
            ->post(route('admin.tickets.assign', $ticket), ['assignee_id' => $this->supportAgent->id])
            ->assertRedirect();
        $this->assertEquals('assigned', $ticket->fresh()->status->value);

        // پاسخ کارشناس → ثبت اولین پاسخ
        $this->assertNull($ticket->first_response_at);
        $this->actingAs($this->supportAgent)
            ->post(route('admin.tickets.reply', $ticket), ['body' => 'در حال بررسی هستیم.'])
            ->assertRedirect();
        $this->assertNotNull($ticket->fresh()->first_response_at);

        // waiting_customer → پاسخ مشتری → in_progress
        $this->actingAs($this->supportAgent)
            ->post(route('admin.tickets.status', $ticket), ['status' => 'waiting_customer'])
            ->assertRedirect();
        $this->assertEquals('waiting_customer', $ticket->fresh()->status->value);

        $this->actingAs($this->customerUser)
            ->post(route('portal.tickets.reply', $ticket), ['body' => 'خب، منتظر نتایج هستم.'])
            ->assertRedirect();
        $this->assertEquals('in_progress', $ticket->fresh()->status->value);
    }

    public function test_agent_scope_sees_only_assigned_tickets(): void
    {
        $ticket = app(TicketService::class)->create([
            'category_id' => $this->category->id, 'subject' => 'بدون تخصیص', 'body' => 'متن',
        ], $this->customerUser, 'panel');

        // کارشناس تازه بدون تخصیص — تیکت را نمی‌بیند
        $this->actingAs($this->supportAgent)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertDontSee($ticket->code);

        // تخصیص → می‌بیند
        $this->actingAs($this->supportManager)
            ->post(route('admin.tickets.assign', $ticket), ['assignee_id' => $this->supportAgent->id]);
        $this->actingAs($this->supportAgent)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee($ticket->code);
    }

    public function test_private_note_hidden_from_customer(): void
    {
        $ticket = app(TicketService::class)->create([
            'category_id' => $this->category->id, 'subject' => 'یادداشت خصوصی', 'body' => 'متن',
        ], $this->customerUser, 'panel');

        // مشتری: فیلد is_private نادیده گرفته می‌شود — پیام عمومی ثبت می‌شود
        $this->actingAs($this->customerUser)
            ->post(route('portal.tickets.reply', $ticket), ['body' => 'پیام مشتری', 'is_private' => '1'])
            ->assertRedirect();
        $this->assertFalse(TicketMessage::where('ticket_id', $ticket->id)->where('body', 'پیام مشتری')->first()->is_private);

        $this->actingAs($this->supportManager)
            ->post(route('admin.tickets.reply', $ticket), ['body' => 'نکته داخلی', 'is_private' => '1'])
            ->assertRedirect();

        $this->assertEquals(3, TicketMessage::where('ticket_id', $ticket->id)->count());
        $this->actingAs($this->customerUser)
            ->get(route('portal.tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('نکته داخلی');
    }

    public function test_resolve_then_close_and_close_permission(): void
    {
        $ticket = app(TicketService::class)->create([
            'category_id' => $this->category->id, 'subject' => 'بستن', 'body' => 'متن',
        ], $this->customerUser, 'panel');

        // کارشناس مجوز close ندارد
        $this->actingAs($this->supportAgent)
            ->post(route('admin.tickets.status', $ticket), ['status' => 'resolved'])
            ->assertForbidden();

        // مدری پشتیبانی: در انتظار بررسی → حل‌شده → بسته‌شده
        $this->actingAs($this->supportManager)
            ->post(route('admin.tickets.status', $ticket), ['status' => 'pending_review']);
        $this->actingAs($this->supportManager)
            ->post(route('admin.tickets.status', $ticket), ['status' => 'resolved'])
            ->assertRedirect();
        $this->assertNotNull($ticket->fresh()->resolved_at);

        $this->actingAs($this->supportManager)
            ->post(route('admin.tickets.status', $ticket), ['status' => 'closed']);
        $this->assertEquals('closed', $ticket->fresh()->status->value);
        $this->assertNotNull($ticket->fresh()->closed_at);

        // پاسخ روی تیکت بسته‌شده ممنوع
        $this->actingAs($this->customerUser)
            ->post(route('portal.tickets.reply', $ticket), ['body' => 'سلام'])
            ->assertSessionHasErrors();
    }

    public function test_satisfaction_rating_only_once_and_after_resolve(): void
    {
        $ticket = app(TicketService::class)->create([
            'category_id' => $this->category->id, 'subject' => 'رضایت', 'body' => 'متن',
        ], $this->customerUser, 'panel');

        // قبل از حل — خطا
        $this->actingAs($this->customerUser)
            ->post(route('portal.tickets.rate', $ticket), ['rating' => 5])
            ->assertSessionHasErrors();

        app(TicketService::class)->changeStatus($ticket, TicketStatus2Helper::pendingReview(), $this->supportManager);
        app(TicketService::class)->changeStatus($ticket, TicketStatus2Helper::resolved(), $this->supportManager);

        $this->actingAs($this->customerUser)
            ->post(route('portal.tickets.rate', $ticket), ['rating' => 5, 'note' => 'سریع حل شد'])
            ->assertRedirect();
        $this->assertEquals(5, $ticket->fresh()->satisfaction_rating);

        // رضایت دوم — ممنوع
        $this->actingAs($this->customerUser)
            ->post(route('portal.tickets.rate', $ticket), ['rating' => 1])
            ->assertSessionHasErrors();
    }

    /* ==================== Scheduler SLA ==================== */

    public function test_sla_scheduler_marks_breach_and_sends_warning(): void
    {
        Notification::fake();

        $ticket = app(TicketService::class)->create([
            'category_id' => $this->category->id, 'subject' => 'SLA', 'body' => 'متن',
        ], $this->customerUser, 'panel');
        app(TicketService::class)->assign($ticket, $this->supportAgent->id, $this->supportManager);

        // هشدار ۷۵٪: پنجره ۲۴۰ دقیقه، سپری‌شده ۲۰۰ دقیقه (۸۳٪) و هنوز مهلت نگذشته
        $ticket->forceFill(['created_at' => now()->subMinutes(200), 'sla_resolve_due' => now()->addMinutes(40)])->save();
        \Illuminate\Support\Facades\Artisan::call('support:check-sla');
        $this->assertNotNull($ticket->fresh()->sla_warned_at);
        Notification::assertSentTo($this->supportAgent, SlaWarningNotification::class);

        // نقض مهلت حل: مهلت گذشته
        $ticket->update(['sla_resolve_due' => now()->subMinutes(10)]);
        \Illuminate\Support\Facades\Artisan::call('support:check-sla');
        $this->assertNotNull($ticket->fresh()->sla_resolve_breached_at);

        // نقض پاسخ اول (پاسخی ثبت نشده): مهلت پاسخ گذشته
        $ticket->update(['sla_first_response_due' => now()->subMinutes(30)]);
        \Illuminate\Support\Facades\Artisan::call('support:check-sla');
        $this->assertNotNull($ticket->fresh()->sla_response_breached_at);

        // تیکت حل‌شده دیگر وضعیت SLA نمی‌گیرد
        $resolved = app(TicketService::class)->create([
            'category_id' => $this->category->id, 'subject' => 'حل‌شده', 'body' => 'متن',
        ], $this->customerUser, 'panel');
        app(TicketService::class)->changeStatus($resolved, TicketStatus2Helper::pendingReview(), $this->supportManager);
        app(TicketService::class)->changeStatus($resolved, TicketStatus2Helper::resolved(), $this->supportManager);
        $resolved->update(['sla_resolve_due' => now()->subHour()]);
        \Illuminate\Support\Facades\Artisan::call('support:check-sla');
        $this->assertNull($resolved->fresh()->sla_resolve_breached_at);
    }

    /* ==================== نیازمندی‌ها ==================== */

    public function test_requirement_full_flow_with_customer_approval_gate(): void
    {
        $service = app(RequirementService::class);

        $requirement = $service->create([
            'title' => 'گزارش خروجی اکسل', 'description' => 'نیاز به گزارش فروش اکسل دارم.',
            'priority' => 'high',
        ], $this->customerUser, 'panel');
        $this->assertMatchesRegularExpression('/^REQ-\d{4}-\d{4}$/', $requirement->code);
        $this->assertEquals('submitted', $requirement->status->value);

        // تخصیص پیش از تأیید مشتری — ممنوع (معیار پذیرش ۵)
        $this->actingAs($this->admin)
            ->post(route('admin.requirements.status', $requirement), ['status' => 'assigned'])
            ->assertSessionHasErrors('status');

        // مشتری دیگر نمی‌تواند تأیید کند
        $this->actingAs($this->customerUserB)
            ->post(route('portal.requirements.approve', $requirement))
            ->assertForbidden();

        // گردش بررسی → تحلیل → برآورد (مدیر فنی — دارنده requirement.*)
        $this->actingAs($this->techManager)
            ->post(route('admin.requirements.status', $requirement), ['status' => 'reviewing'])
            ->assertRedirect();
        $this->actingAs($this->techManager)
            ->post(route('admin.requirements.status', $requirement), ['status' => 'analyzed']);

        // برآورد توسط مدیر فنی (ورودی تومان → ریال)
        $this->actingAs($this->techManager)
            ->post(route('admin.requirements.estimate', $requirement), [
                'estimate_hours' => '12', 'estimate_amount' => '5000000',
            ])
            ->assertRedirect();
        $requirement->refresh();
        $this->assertEquals('estimated', $requirement->status->value);
        $this->assertEquals(50_000_000, $requirement->estimate_amount); // تومان → ریال

        // تأیید توسط مشتریِ صاحب پرونده
        $this->actingAs($this->customerUser)
            ->post(route('portal.requirements.approve', $requirement))
            ->assertRedirect();
        $this->assertEquals('customer_approved', $requirement->fresh()->status->value);

        // رد پس از تأیید مشتری — ممنوع
        $this->actingAs($this->admin)
            ->post(route('admin.requirements.reject', $requirement), ['reason' => 'x'])
            ->assertSessionHasErrors('status');

        // تخصیص → اجرا → تست → تحویل
        foreach (['assigned', 'in_progress', 'testing', 'delivered'] as $st) {
            $this->actingAs($this->admin)
                ->post(route('admin.requirements.status', $requirement), ['status' => $st]);
        }
        $this->assertEquals('delivered', $requirement->fresh()->status->value);
        $this->assertDatabaseHas('requirement_histories', ['requirement_id' => $requirement->id, 'to_status' => 'delivered']);
    }

    public function test_requirement_reject_path_before_approval(): void
    {
        $service = app(RequirementService::class);
        $requirement = $service->create([
            'title' => 'نیازمندی ردشدنی', 'description' => 'متن',
        ], $this->customerUser, 'panel');

        $this->actingAs($this->techManager)
            ->post(route('admin.requirements.status', $requirement), ['status' => 'reviewing']);
        $this->actingAs($this->techManager)
            ->post(route('admin.requirements.reject', $requirement), ['reason' => 'خارج از محدوده پشتیبانی']);

        $requirement->refresh();
        $this->assertEquals('rejected', $requirement->status->value);
        $this->assertStringContainsString('خارج از محدوده', $requirement->rejection_reason);
    }

    public function test_requirement_horizontal_access_blocked(): void
    {
        $service = app(RequirementService::class);
        $requirement = $service->create([
            'title' => 'نیازمندی محرمانه', 'description' => 'متن',
        ], $this->customerUser, 'panel');

        $this->actingAs($this->customerUserB)
            ->get(route('portal.requirements.show', $requirement))
            ->assertForbidden();
    }

    public function test_support_settings_and_report_pages(): void
    {
        $this->actingAs($this->supportManager)
            ->get(route('admin.support.categories'))
            ->assertOk()
            ->assertSee('سایت پایین آمده');

        $this->actingAs($this->supportManager)
            ->get(route('admin.support.sla-rules'))
            ->assertOk()
            ->assertSee('بحرانی');

        $this->actingAs($this->supportManager)
            ->get(route('admin.support.report'))
            ->assertOk();

        // کارشناس به مدیریت SLA دسترسی ندارد
        $this->actingAs($this->supportAgent)
            ->post(route('admin.support.sla-rules.store'), ['title' => 'x', 'first_response_minutes' => 5, 'resolve_minutes' => 10])
            ->assertForbidden();
    }

    public function test_attachment_upload_and_horizontal_protection(): void
    {
        $ticket = app(TicketService::class)->create([
            'category_id' => $this->category->id, 'subject' => 'پیوست', 'body' => 'متن',
        ], $this->customerUser, 'panel');

        $this->actingAs($this->customerUser)
            ->post(route('portal.tickets.reply', $ticket), [
                'body' => 'فایل خطا ضمیمه شد',
                'attachment' => \Illuminate\Http\Testing\File::fake()->create('log.txt', 10),
            ])
            ->assertRedirect();

        $message = TicketMessage::where('ticket_id', $ticket->id)->whereNotNull('attachment_path')->firstOrFail();

        // صاحب تیکت می‌تواند دانلود کند
        $this->actingAs($this->customerUser)
            ->get(route('portal.tickets.attachment', [$ticket, $message->id]))
            ->assertOk();

        // مشتری دیگر — ۴۰۳
        $this->actingAs($this->customerUserB)
            ->get(route('portal.tickets.attachment', [$ticket, $message->id]))
            ->assertForbidden();
    }
}

/** کمکی کوچک برای وضعیت‌ها در تست */
class TicketStatus2Helper
{
    public static function pendingReview(): \App\Enums\TicketStatus
    {
        return \App\Enums\TicketStatus::PendingReview;
    }

    public static function resolved(): \App\Enums\TicketStatus
    {
        return \App\Enums\TicketStatus::Resolved;
    }
}
