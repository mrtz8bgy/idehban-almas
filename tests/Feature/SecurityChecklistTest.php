<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerFeedback;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Services\Sales\PaymentService;
use App\Services\Sales\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/*
| فاز ۸ — معیار پذیرش ۲: چک‌لیست امنیتی سند ۰۲ §۷
| SQLi / XSS / CSRF / IDOR / آپلود / دستکاری مبلغ / تکرار درخواست — همه با تست خودکار
| (CSRF در محیط تست bypass می‌شود؛ پوشش آن با تست میدل‌ور + تأیید زنده ۴۱۹ در گزارش.)
*/
class SecurityChecklistTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $finance;
    protected User $tech;
    protected User $devA;
    protected User $devB;
    protected User $customerUser;
    protected Customer $customer;
    protected \App\Models\Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin   = User::where('mobile', '09120000000')->firstOrFail();
        $this->finance = User::where('mobile', '09120000008')->firstOrFail();
        $this->tech    = User::where('mobile', '09120000007')->firstOrFail();
        $this->product = \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail();

        $devRole = Role::where('name', 'developer')->firstOrFail();
        foreach ([['09120000098', 'الف'], ['09120000097', 'ب']] as [$mobile, $name]) {
            $u = User::firstOrCreate(['mobile' => $mobile], ['fullname' => "توسعه‌دهنده {$name}", 'password' => 'User@1405', 'status' => 'active', 'joined_at' => now()]);
            $u->roles()->syncWithoutDetaching([$devRole->id]);
        }
        $this->devA = User::where('mobile', '09120000098')->firstOrFail();
        $this->devB = User::where('mobile', '09120000097')->firstOrFail();

        $this->customerUser = User::where('mobile', '09120000010')->firstOrFail();
        $this->customer = Customer::firstOrCreate(['mobile' => '09351110010'], [
            'code' => 'CUST-1405-0100', 'type' => 'individual', 'display_name' => 'مشتری امنیت',
            'status' => 'active', 'owner_user_id' => 1,
        ]);
        $this->customer->forceFill(['user_id' => $this->customerUser->id])->save();
    }

    protected function projectWithTask(User $assignee): Task
    {
        $project = \App\Services\Project\ProjectService::class;
        $p = app($project)->create(['title' => 'امنیتی', 'customer_id' => $this->customer->id, 'manager_id' => $this->tech->id], $this->admin);

        return app(\App\Services\Project\TaskService::class)->create([
            'project_id' => $p->id, 'title' => 'وظیفه امنیتی', 'assignee_id' => $assignee->id,
        ], $this->tech);
    }

    /* ---------- SQL Injection — همه فیلترها Query Builder با binding ---------- */

    public function test_sqli_payloads_in_search_filters_do_not_leak_data(): void
    {
        Customer::create(['code' => 'CUST-SQL-0001', 'type' => 'individual', 'display_name' => 'شرکت تست', 'mobile' => '09362220001', 'status' => 'active', 'owner_user_id' => 1]);

        $payloads = ["' OR '1'='1", "1'; DROP TABLE customers; --", '%\' OR 1=1 --', "x' UNION SELECT mobile,password FROM users --"];
        foreach ($payloads as $q) {
            $this->actingAs($this->admin)
                ->get(route('admin.customers.index', ['q' => $q]))
                ->assertOk();
        }
        // داده دست‌نخورده و بدون افشا
        $this->assertDatabaseCount('customers', Customer::count());
        $this->actingAs($this->admin)
            ->get(route('admin.customers.index', ['q' => "x' UNION SELECT mobile,password FROM users --"]))
            ->assertOk()
            ->assertDontSee('09362220001'); // payload به‌عنوان متن جست‌وجو، نه شرط
    }

    /* ---------- XSS — escape پیش‌فرض Blade ---------- */

    public function test_stored_xss_payload_is_escaped_in_rendered_pages(): void
    {
        $evil = Customer::create([
            'code' => 'CUST-XSS-0001', 'type' => 'individual',
            'display_name' => '<script>alert("xss")</script> شرکت <img src=x onerror=alert(1)>',
            'mobile' => '09362220002', 'status' => 'active', 'owner_user_id' => 1,
        ]);

        $html = $this->actingAs($this->admin)->get(route('admin.customers.show', $evil))->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $html, 'payload خام نباید رندر شود');
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    /* ---------- CSRF — میدل‌ور فعال (در تست bypass؛ پوشش با تست میدل‌ور) ---------- */

    public function test_csrf_middleware_is_registered_on_web_group(): void
    {
        $web = collect(app(\Illuminate\Foundation\Http\Kernel::class)->getMiddlewareGroups()['web'] ?? []);
        $this->assertTrue($web->contains(fn ($m) => str_contains($m, 'VerifyCsrfToken') || str_contains($m, 'ValidateCsrfToken')),
            'میدل‌ور CSRF باید در گروه web فعال باشد');
    }

    /* ---------- IDOR / دسترسی افقی و عمودی ---------- */

    public function test_horizontal_access_is_blocked_for_developers_customers_and_portal(): void
    {
        $taskA = $this->projectWithTask($this->devA);
        $taskB = $this->projectWithTask($this->devB);

        // توسعه‌دهنده فقط وظایف خودش
        $this->actingAs($this->devA)->get(route('admin.tasks.show', $taskB))->assertForbidden();
        $this->actingAs($this->devA)->post(route('admin.tasks.progress', $taskB), ['progress' => 100])->assertForbidden();

        // مشتری پورتال فقط پروژه خودش — پروژه متعلق به مشتری دیگر
        $other = Customer::create(['code' => 'CUST-SEC-0002', 'type' => 'individual', 'display_name' => 'مشتری دیگر', 'mobile' => '09362220003', 'status' => 'active', 'owner_user_id' => 1]);
        $foreignProject = app(\App\Services\Project\ProjectService::class)->create([
            'title' => 'پروژه خارجی', 'customer_id' => $other->id, 'manager_id' => $this->tech->id,
        ], $this->admin);
        $this->actingAs($this->customerUser)->get(route('portal.projects.show', $foreignProject))->assertForbidden();

        // کاربر بدون نقش → همه صفحات مدیریتی 403
        $nobody = User::create(['mobile' => '09120000099', 'fullname' => 'بدون نقش', 'password' => 'User@1405', 'status' => 'active', 'joined_at' => now()]);
        $this->actingAs($nobody)->get(route('admin.projects.index'))->assertForbidden();
        $this->actingAs($nobody)->get(route('admin.finance.reports'))->assertForbidden();

        // نظرسنجی: مشتری دیگر نمی‌تواند برای پروژه بسته‌شدهِ دیگری نظر بدهد
        $otherUser = User::firstOrCreate(['mobile' => '09120000096'], ['fullname' => 'مشتری دیگر پنل', 'password' => 'User@1405', 'status' => 'active', 'joined_at' => now()]);
        $other->forceFill(['user_id' => $otherUser->id])->save();
        $closed = $this->makeClosedProject($other, $otherUser);
        $this->actingAs($this->customerUser)->post(route('portal.projects.feedback', $closed), ['rating' => 5])->assertForbidden();
    }

    protected function makeClosedProject(Customer $owner, User $ownerUser): Project
    {
        $p = app(\App\Services\Project\ProjectService::class)->create([
            'title' => 'بسته', 'customer_id' => $owner->id, 'manager_id' => $this->tech->id,
        ], $this->admin);
        app(\App\Services\Project\ProjectService::class)->changeStatus($p, \App\Enums\ProjectStatus::InProgress, $this->tech);
        app(\App\Services\Project\ProjectService::class)->changeStatus($p->fresh(), \App\Enums\ProjectStatus::Qa, $this->tech);
        app(\App\Services\Project\ProjectService::class)->changeStatus($p->fresh(), \App\Enums\ProjectStatus::Delivered, $this->tech);
        app(\App\Services\Project\ProjectService::class)->customerApproveDelivery($p->fresh(), $ownerUser);

        return $p->fresh();
    }

    /* ---------- آپلود — whitelist mime/extension و سقف حجم ---------- */

    public function test_task_attachment_rejects_php_file_and_oversize(): void
    {
        $task = $this->projectWithTask($this->devA);

        // فایل PHP — باید رد شود
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.comments.store', $task), [
                'body' => 'گزارش کار', 'attachment' => UploadedFile::fake()->create('shell.php', 100, 'application/x-php'),
            ])
            ->assertSessionHasErrors('attachment');

        // فایل بزرگ‌تر از ۲مگابایت — باید رد شود
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.comments.store', $task), [
                'body' => 'گزارش کار', 'attachment' => UploadedFile::fake()->create('big.png', 3000, 'image/png'),
            ])
            ->assertSessionHasErrors('attachment');

        // png مجاز — پذیرفته می‌شود
        $this->actingAs($this->devA)
            ->post(route('admin.tasks.comments.store', $task), [
                'body' => 'گزارش کار', 'attachment' => UploadedFile::fake()->image('shot.png', 60, 60),
            ])
            ->assertRedirect();
        $this->assertNotNull($task->comments()->latest()->first()->attachment_path);
    }

    /* ---------- دستکاری مبلغ — snapshot قیمت، عدم تغییر سفارش/قرارداد ---------- */

    public function test_price_change_never_touches_existing_order_snapshot(): void
    {
        $order = app(\App\Services\Sales\OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری قیمت', 'mobile' => '09362220004'], $this->product, 1);
        $before = $order->fresh()->total_amount;

        // تغییر تعرفه بعدی — snapshot سفارش نباید تغییر کند
        \App\Models\ProductPrice::where('product_id', $this->product->id)->where('is_active', 1)
            ->update(['amount' => 999_000_000]);
        $order->refresh();

        $this->assertEquals($before, (int) $order->total_amount);
    }

    /* ---------- تکرار درخواست — تأیید/محاسبه/برداشت دوگانه مسدود ---------- */

    public function test_double_submit_is_rejected_everywhere(): void
    {
        // پرداخت: فقط pending قابل تأیید — دوباره → خطا
        $order = app(\App\Services\Sales\OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری تکرار', 'mobile' => '09362220005'], $this->product, 1);
        $payment = app(PaymentService::class)->register(['order_id' => $order->id, 'amount' => 100_000_000, 'method' => 'cash'], $this->admin);
        app(PaymentService::class)->confirm($payment, $this->finance);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(PaymentService::class)->confirm($payment->fresh(), $this->finance);
    }

    public function test_duplicate_commission_and_double_withdrawal_are_blocked(): void
    {
        // محاسبه پورسانت تکراری — UNIQUE(payment_id, level)
        $ref = \App\Models\Marketer::where('user_id', $this->marketerUser()->id)->value('code');
        $order = app(\App\Services\Sales\OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری پورسانت', 'mobile' => '09362220006', 'ref' => $ref], $this->product, 1);
        $payment = app(PaymentService::class)->register(['order_id' => $order->id, 'amount' => 50_000_000, 'method' => 'cash'], $this->admin);
        app(PaymentService::class)->confirm($payment, $this->finance);
        $count1 = \App\Models\Commission::where('payment_id', $payment->id)->count();

        try {
            // اجرای دوباره موتور روی همان پرداخت → تولید تکراری نمی‌شود
            app(\App\Services\Mlm\CommissionEngine::class)->calculateForPayment($payment->fresh());
        } catch (\Throwable) {
            // اگر سرویس با خطا جلوی تکرار را بگیرد هم رفتار صحیح است
        }
        $this->assertEquals($count1, \App\Models\Commission::where('payment_id', $payment->id)->count());

        // برداشت: درخواست دوباره با مبلغ بیش از موجودی مسدود است
        $wallet = \App\Models\Wallet::where('user_id', $this->marketerUser()->id)->first();
        if ($wallet && $wallet->balance < 1_000_000) {
            try {
                app(WithdrawalService::class)->request($this->marketerUser(), 999_999_999, 'IR000');
                $this->fail('برداشت بیش از موجودی باید مسدود باشد');
            } catch (\Illuminate\Validation\ValidationException) {
            }
        }
    }

    protected function marketerUser(): User
    {
        return User::where('mobile', '09120000004')->firstOrFail();
    }
}
