<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Attribution;
use App\Models\Commission;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerFeedback;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Project;
use App\Models\ReferralVisit;
use App\Models\Task;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\WithdrawalRequest;
use App\Services\Mlm\CommissionEngine;
use App\Services\Project\ProjectService;
use App\Services\Project\TaskService;
use App\Services\Sales\ContractService;
use App\Services\Sales\OrderService;
use App\Services\Sales\PaymentService;
use App\Services\Sales\QuotationService;
use App\Services\Sales\WithdrawalService;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
| فاز ۸ — معیار پذیرش ۱: سناریوی یکپارچگی ۸ مرحله‌ای سند ۰۵ §۱۰ به‌صورت تست خودکار سبز.
| ۱) بازاریاب لینک می‌سازد ۲) بازدیدکننده از لینک سفارش ثبت می‌کند (سرنخ/مشتری + attribution)
| ۳) سفارش در CRM و داشبورد فروش ظاهر می‌شود ۴) پیش‌فاکتور → قرارداد → پرداخت تأیید
| ۵) موتور پورسانت اجرا (مستقیم؛ چندسطحی فقط با فعال‌سازی) ۶) کیف پول به‌روز؛ برداشت → تسویه
| ۷) پروژه از قرارداد ایجاد؛ تحویل؛ تأیید مشتری؛ نظرسنجی رضایت
| ۸) اعداد در داشبورد مدیر کل و گزارش مالی با DB منطبق است.
*/
class IntegrationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $finance;
    protected User $tech;
    protected User $marketer;
    protected User $customerUser;
    protected Customer $customer;
    protected Product $product;
    protected string $refCode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin   = User::where('mobile', '09120000000')->firstOrFail();
        $this->finance = User::where('mobile', '09120000008')->firstOrFail();
        $this->tech    = User::where('mobile', '09120000007')->firstOrFail();
        $this->marketer = User::where('mobile', '09120000004')->firstOrFail(); // بازاریاب X
        $this->refCode = \App\Models\Marketer::where('user_id', $this->marketer->id)->value('code');
        $this->product = Product::where('slug', 'wordpress-shop')->firstOrFail();

        // مشتری متصل به پنل مشتری
        $this->customerUser = User::where('mobile', '09120000010')->firstOrFail();
        $this->customer = Customer::firstOrCreate(['mobile' => '09351110010'], [
            'code' => 'CUST-1405-0100', 'type' => 'individual', 'display_name' => 'مشتری یکپارچگی',
            'status' => 'active', 'owner_user_id' => 1,
        ]);
        $this->customer->forceFill(['user_id' => $this->customerUser->id])->save();
    }

    /** مرحله ۱ و ۲ — از HTTP واقعی: لینک معرف → بازدید → سفارش عمومی */
    protected function stepOneTwo(): Order
    {
        // ۱) بازاریاب لینک اختصاصی دارد و بازدید ثبت می‌شود
        $this->get("/r/{$this->refCode}")
            ->assertRedirect(route('public.home'))
            ->assertCookie('ref_code');
        $this->assertDatabaseHas('referral_visits', ['code' => $this->refCode]);

        // ۲) بازدیدکننده سفارش ثبت می‌کند — سرنخ/پرونده + attribution در لحظه ثبت
        $response = $this->post(route('public.order.store', $this->product->slug), [
            'full_name' => $this->customer->display_name,
            'mobile'    => $this->customer->mobile,
            'ref'       => $this->refCode,
        ]);
        $response->assertRedirect();

        $order = Order::where('customer_id', $this->customer->id)->where('ref_code', $this->refCode)->latest()->firstOrFail();
        $this->assertEquals($this->marketer->id, $order->marketer_user_id);
        $this->assertNotNull($order->attribution_id);
        $this->assertDatabaseHas('attributions', [
            'id' => $order->attribution_id, 'marketer_id' => \App\Models\Marketer::where('user_id', $this->marketer->id)->value('id'),
        ]);

        return $order;
    }

    /** مرحله ۳ — سفارش در CRM/داشبورد فروش ظاهر می‌شود */
    protected function stepThree(Order $order): void
    {
        $this->actingAs($this->admin)->get(route('admin.orders.index', ['q' => $order->code]))
            ->assertOk()->assertSee($order->code);
        $this->actingAs($this->admin)->get(route('admin.customers.index', ['q' => $this->customer->mobile]))
            ->assertOk()->assertSee($this->customer->display_name);
    }

    /** مرحله ۴ — پیش‌فاکتور → قرارداد → پرداخت تأیید */
    protected function stepFour(Order $order): Contract
    {
        $quotation = app(QuotationService::class)->create($order->fresh(), 'پیش‌فاکتور یکپارچگی', 7, $this->admin);
        app(QuotationService::class)->send($quotation, $this->admin);
        $this->assertEquals('quotation_sent', $order->fresh()->status->value);

        $payment = app(PaymentService::class)->register([
            'order_id' => $order->id, 'amount' => 400_000_000, 'method' => 'bank_transfer',
        ], $this->admin);
        app(PaymentService::class)->confirm($payment, $this->finance);

        $contract = app(ContractService::class)->createFromOrder($order->fresh(), [], $this->admin);
        app(ContractService::class)->sign($contract, $this->admin);

        $this->assertEquals('contract_signed', $order->fresh()->status->value);
        $this->assertEquals('active', $contract->fresh()->status->value);
        $this->assertEquals(400_000_000, (int) $contract->total_amount);

        return $contract;
    }

    /** مرحله ۵ و ۶ — پورسانت مستقیم، کیف پول، برداشت و تسویه */
    protected function stepFiveSix(Order $order): WithdrawalRequest
    {
        $marketerId = \App\Models\Marketer::where('user_id', $this->marketer->id)->value('id');

        // پورسانت مستقیم ۱۰٪ در دوره نگه‌داشت؛ چندسطحی به‌صورت پیش‌فرض غیرفعال است
        $commissions = Commission::where('order_id', $order->id)->get();
        $this->assertCount(1, $commissions, 'فقط پورسانت مستقیم (سطح ۰)');
        $this->assertEquals(0, $commissions[0]->level);
        $this->assertEquals(40_000_000, (int) $commissions[0]->amount); // ۱۰٪ × ۴۰۰م
        $this->assertNotNull($commissions[0]->rule_id); // snapshot قانون

        // آزادسازی نگه‌داشت → تأیید → واریز به کیف پول
        Commission::where('order_id', $order->id)->update(['hold_until' => now()->subMinute()]);
        app(CommissionEngine::class)->releaseHolds();
        $commission = $commissions[0]->fresh();
        app(CommissionEngine::class)->approve($commission, $this->finance);

        $wallet = Wallet::where('user_id', $this->marketer->id)->firstOrFail();
        $this->assertEquals(40_000_000, (int) $wallet->balance);
        $this->assertEquals(40_000_000, (int) WalletTransaction::where('wallet_id', $wallet->id)->where('direction', 'credit')->sum('amount'));

        // درخواست برداشت → تأیید → در حال واریز → تسویه دستی با شماره پیگیری
        $withdrawal = app(WithdrawalService::class)->request($this->marketer, 40_000_000, 'IR120570028180010277799101');
        app(WithdrawalService::class)->approve($withdrawal, $this->finance);
        app(WithdrawalService::class)->markProcessing($withdrawal, $this->finance);
        app(WithdrawalService::class)->markPaid($withdrawal->fresh(), 'TR-INT-001', $this->finance);

        $this->assertEquals(0, (int) $wallet->fresh()->balance);
        $this->assertDatabaseHas('financial_transactions', [
            'ref_type' => 'payout', 'ref_id' => $withdrawal->id, 'type' => 'expense',
        ]);

        return $withdrawal;
    }

    /** مرحله ۷ — پروژه از قرارداد، تحویل دوگانه، نظرسنجی رضایت */
    protected function stepSeven(Contract $contract): Project
    {
        $project = app(ProjectService::class)->create([
            'title' => 'پروژه یکپارچگی', 'customer_id' => $contract->customer_id,
            'contract_id' => $contract->id, 'manager_id' => $this->tech->id,
        ], $this->admin);

        $task = app(TaskService::class)->create([
            'project_id' => $project->id, 'title' => 'اجرا', 'assignee_id' => $this->tech->id, 'estimate_hours' => 4,
        ], $this->tech);
        foreach ([TaskStatus::InProgress, TaskStatus::Review, TaskStatus::Done] as $st) {
            app(TaskService::class)->changeStatus($task->fresh(), $st, $this->tech);
        }

        // تحویل با مجوز مدیر فنی + همه وظایف done
        app(\App\Services\Project\ProjectService::class)->changeStatus($project->fresh(), ProjectStatus::InProgress, $this->tech);
        app(\App\Services\Project\ProjectService::class)->changeStatus($project->fresh(), ProjectStatus::Qa, $this->tech);
        app(\App\Services\Project\ProjectService::class)->changeStatus($project->fresh(), ProjectStatus::Delivered, $this->tech);
        $this->assertNotNull($project->fresh()->delivered_at);

        // تأیید مشتری از پورتال (HTTP واقعی)
        $this->actingAs($this->customerUser)
            ->post(route('portal.projects.approveDelivery', $project->fresh()))
            ->assertRedirect();
        $this->assertEquals('closed', $project->fresh()->status->value);
        $this->assertNotNull($project->fresh()->customer_approved_at);

        // نظرسنجی رضایت از پورتال — یک‌بار؛ تکرار رد می‌شود
        $this->actingAs($this->customerUser)
            ->post(route('portal.projects.feedback', $project->fresh()), ['rating' => 5, 'comment' => 'عالی بود'])
            ->assertRedirect();
        $feedback = CustomerFeedback::where('project_id', $project->id)->firstOrFail();
        $this->assertEquals(5, $feedback->rating);

        $this->actingAs($this->customerUser)
            ->post(route('portal.projects.feedback', $project->fresh()), ['rating' => 1])
            ->assertSessionHasErrors('rating');

        return $project;
    }

    public function test_full_eight_step_integration_scenario(): void
    {
        /* ۱+۲ */ $order = $this->stepOneTwo();
        /* ۳   */ $this->stepThree($order);
        /* ۴   */ $contract = $this->stepFour($order);
        /* ۵+۶ */ $withdrawal = $this->stepFiveSix($order);
        /* ۷   */ $project = $this->stepSeven($contract);

        /* ۸) اعداد داشبورد مدیر کل و گزارش مالی با کوئری مستقیم DB منطبق است */
        $response = $this->actingAs($this->admin)->get(route('admin.management-dashboard'));
        $response->assertOk();
        $finTiles = collect($response->viewData('sections')['finance']['tiles'])->pluck('value', 'label');

        $dbIncome = (int) FinancialTransaction::where('type', 'income')->sum('amount');
        $dbExpense = (int) FinancialTransaction::where('type', 'expense')->sum('amount');
        $this->assertEquals(400_000_000, $dbIncome);      // وصولی قرارداد
        $this->assertEquals(40_000_000, $dbExpense);      // تسویه برداشت
        $this->assertEquals(400_000_000, $finTiles['درآمد این ماه (شمسی)']);
        $this->assertEquals(40_000_000, $finTiles['هزینه این ماه (شمسی)']);
        $this->assertEquals($dbIncome - $dbExpense, $finTiles['سود این ماه (شمسی)']);

        // گزارش مالی رندر می‌شود و سود قرارداد تفکیکی درست است
        $this->actingAs($this->finance)->get(route('admin.finance.reports'))->assertOk();
        $profit = app(\App\Services\Finance\FinanceService::class)->contractProfit($contract->fresh());
        $this->assertEquals(400_000_000, $profit['received']);
        $this->assertEquals(40_000_000, $profit['commissions']); // پورسانت نهایی
        $this->assertEquals(0, $profit['direct_costs']);
        $this->assertEquals(360_000_000, $profit['profit']);

        // موجودی کیف پول = Σ تراکنش‌های دفتر (پس از تسویه صفر)
        $wallet = Wallet::where('user_id', $this->marketer->id)->first();
        $this->assertEquals(0, (int) WalletTransaction::where('wallet_id', $wallet->id)
            ->selectRaw("SUM(CASE WHEN direction='credit' THEN amount ELSE -amount END) AS bal")->value('bal'));
    }
}
