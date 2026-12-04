<?php

namespace Tests\Feature;

use App\Enums\FinancialType;
use App\Models\Commission;
use App\Models\Contract;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentInstallment;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectCost;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\Finance\FinanceService;
use App\Services\Finance\ProjectCostService;
use App\Services\Mlm\CommissionEngine;
use App\Services\Sales\ContractService;
use App\Services\Sales\OrderService;
use App\Services\Sales\PaymentService;
use App\Services\Sales\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| فاز ۷ — مالی و گزارش‌های مدیریتی
| معیارهای پذیرش سند ۰۷ §۹:
|  ۱) سناریو مرجع: قرارداد ۴۰م + پرداخت + هزینه → سود = عدد دقیق (تست عددی)
|  ۲) اجزای سود تفکیکی و جمع = نهایی
|  ۳) اقساط overdue با Scheduler + مانده درست
|  ۴) CSV با مجوز export و بدون داده خارج از scope
|  ۵) اعداد داشبورد مدیر کل = کوئری مستقیم DB
|  ۶) append-only — گزارش هیچ رکورد حذف‌شده‌ای نشان نمی‌دهد
*/
class FinanceReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $finance;
    protected User $tech;
    protected User $marketer;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin    = User::where('mobile', '09120000000')->firstOrFail();
        $this->finance  = User::where('mobile', '09120000008')->firstOrFail();
        $this->tech     = User::where('mobile', '09120000007')->firstOrFail();
        $this->marketer = User::where('mobile', '09120000004')->firstOrFail(); // بازاریاب دمو
        $this->product  = Product::where('slug', 'wordpress-shop')->firstOrFail(); // ۴۰م تومان
    }

    /** سفارش با انتساب بازاریاب (پورسانت مستقیم ۱۰٪) + قرارداد فعال ۴۰م تومان */
    protected function contractWithAttribution(): array
    {
        $order = app(OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری مالی', 'mobile' => '09361117001', 'ref' => $this->marketer->marketer->code],
            $this->product,
            1,
        );

        $finance = $this->finance;
        $pay1 = app(PaymentService::class)->register(['order_id' => $order->id, 'amount' => 150_000_000, 'method' => 'bank_transfer'], $this->admin);
        app(PaymentService::class)->confirm($pay1, $finance);
        $pay2 = app(PaymentService::class)->register(['order_id' => $order->id, 'amount' => 250_000_000, 'method' => 'cash'], $this->admin);
        app(PaymentService::class)->confirm($pay2, $finance);

        $contract = app(ContractService::class)->createFromOrder($order->fresh(), [], $this->admin);
        app(ContractService::class)->sign($contract, $this->admin);

        return [$order, $contract, $pay1, $pay2];
    }

    /** پورسانت‌های معلق → نهایی (آزادسازی نگه‌داشت + تأیید) */
    protected function settleCommissions(Order $order): void
    {
        Commission::where('order_id', $order->id)->update(['hold_until' => now()->subMinute()]);
        app(CommissionEngine::class)->releaseHolds();
        foreach (Commission::where('order_id', $order->id)->get() as $commission) {
            app(CommissionEngine::class)->approve($commission, $this->finance);
        }
    }

    /* ============ ۱+۲ — سناریو مرجع عددی: قرارداد ۴۰م ============ */

    public function test_reference_scenario_contract_profit_is_exact_and_parts_sum(): void
    {
        [$order, $contract, $pay1, $pay2] = $this->contractWithAttribution();
        $this->settleCommissions($order);

        // هزینه مستقیم تأییدشده ۵م تومان
        $category = FinancialCategory::where('title', FinanceService::SOURCE_CATEGORY_KEYS['project_cost'])->firstOrFail();
        $cost = app(ProjectCostService::class)->create([
            'project_id' => null, 'contract_id' => $contract->id,
            'category_id' => $category->id, 'title' => 'سرور و دامنه',
            'amount' => 50_000_000, 'spent_at' => now()->startOfDay(),
            'cost_type' => 'direct',
        ], $this->tech);
        $this->assertNull($cost->approved_by);

        // ویرایش پیش از تأیید مجاز است
        app(ProjectCostService::class)->update($cost, ['title' => 'سرور، دامنه و CDN'], $this->tech);
        $this->assertEquals('سرور، دامنه و CDN', $cost->fresh()->title);

        $cost = app(ProjectCostService::class)->approve($cost, $this->finance);
        $this->assertNotNull($cost->approved_by);

        /* ----- معیار ۱: سود نمایش‌داده‌شده = عدد دقیق ----- */
        $profit = app(FinanceService::class)->contractProfit($contract->fresh());
        $this->assertEquals(400_000_000, $profit['contract_total']);      // قرارداد ۴۰م
        $this->assertEquals(400_000_000, $profit['received']);            // وصولی ۱۵م+۲۵م
        $this->assertEquals(0, $profit['remaining']);                     // مانده صفر
        $this->assertEquals(50_000_000, $profit['direct_costs']);         // هزینه مستقیم تأییدشده
        $this->assertEquals(40_000_000, $profit['commissions']);          // پورسانت ۱۰٪ × ۴۰۰م
        $this->assertEquals(310_000_000, $profit['profit']);              // ۴۰۰م − ۵۰م − ۴۰م

        /* ----- معیار ۲: اجزای تفکیکی و جمع اجزا = سود نهایی ----- */
        $this->assertEquals(
            $profit['received'] - $profit['direct_costs'] - $profit['commissions'],
            $profit['profit'],
        );
        foreach (['received', 'direct_costs', 'commissions'] as $part) {
            $this->assertGreaterThan(0, $profit[$part], "جزء {$part} باید غیرصفر باشد");
        }

        /* ----- دفتر کل: تراکنش خودکار پرداخت‌ها + هزینه ----- */
        $this->assertDatabaseHas('financial_transactions', ['ref_type' => 'payment', 'ref_id' => $pay1->id, 'type' => 'income', 'amount' => 150_000_000]);
        $this->assertDatabaseHas('financial_transactions', ['ref_type' => 'payment', 'ref_id' => $pay2->id, 'type' => 'income', 'amount' => 250_000_000]);
        $this->assertDatabaseHas('financial_transactions', ['ref_type' => 'project_cost', 'ref_id' => $cost->id, 'type' => 'expense', 'amount' => 50_000_000]);

        // خلاصه دفتر کل: درآمد ۴۰۰م، هزینه ۵۰م، خالص ۳۵۰م
        [$from, $to] = [now()->subDays(2)->startOfDay(), now()->addDays(2)];
        $summary = app(FinanceService::class)->ledgerSummary($from, $to);
        $this->assertEquals(400_000_000, $summary['income']);
        $this->assertEquals(50_000_000, $summary['expense']);
        $this->assertEquals(350_000_000, $summary['net']);
    }

    public function test_source_transaction_generation_is_idempotent(): void
    {
        $customer = \App\Models\Customer::create(['code' => 'CUST-FIN-0001', 'type' => 'individual', 'display_name' => 'مشتری تست', 'mobile' => '09360000001', 'status' => 'active', 'owner_user_id' => 1]);
        $pay = Payment::create(['code' => 'PAY-TST-0001', 'customer_id' => $customer->id, 'amount' => 100_000, 'method' => 'cash', 'paid_at' => now(), 'status' => 'confirmed']);
        $fin = app(FinanceService::class);

        $fin->ensureSourceTransaction('payment', $pay->id, FinancialType::Income, 100_000, 'تست', now(), null, null, $this->admin);
        $fin->ensureSourceTransaction('payment', $pay->id, FinancialType::Income, 100_000, 'تست', now(), null, null, $this->admin);
        $fin->ensureSourceTransaction('payment', $pay->id, FinancialType::Income, 100_000, 'تست', now(), null, null, $this->admin);

        $this->assertEquals(1, FinancialTransaction::where('ref_type', 'payment')->where('ref_id', $pay->id)->count());
    }

    /* ============ هزینه تأییدشده قطعی است (append-only) ============ */

    public function test_approved_cost_is_immutable_and_unapproved_can_be_deleted(): void
    {
        [$order, $contract] = $this->contractWithAttribution();
        $category = FinancialCategory::where('type', 'expense')->whereNull('parent_id')->firstOrFail();
        $service = app(ProjectCostService::class);

        $approved = $service->create([
            'contract_id' => $contract->id, 'category_id' => $category->id,
            'title' => 'لایسنس', 'amount' => 10_000_000, 'spent_at' => now()->startOfDay(), 'cost_type' => 'direct',
        ], $this->tech);
        $approved = $service->approve($approved, $this->finance);

        // ویرایش/حذف هزینه تأییدشده مسدود است
        try {
            $service->update($approved, ['title' => 'هک'], $this->admin);
            $this->fail('ویرایش هزینه تأییدشده باید مسدود باشد');
        } catch (\Illuminate\Validation\ValidationException) {
        }
        try {
            $service->delete($approved, $this->admin);
            $this->fail('حذف هزینه تأییدشده باید مسدود باشد');
        } catch (\Illuminate\Validation\ValidationException) {
        }
        $this->assertEquals('لایسنس', $approved->fresh()->title);

        // هزینه تأییدنشده حذف‌پذیر است
        $draft = $service->create([
            'contract_id' => $contract->id, 'category_id' => $category->id,
            'title' => 'اشتباه تایپی', 'amount' => 5_000, 'spent_at' => now()->startOfDay(), 'cost_type' => 'overhead',
        ], $this->tech);
        $service->delete($draft, $this->admin);
        $this->assertDatabaseMissing('project_costs', ['id' => $draft->id]);
        $this->assertDatabaseCount('financial_transactions', 3); // دو پرداخت + هزینه تأییدشده؛ حذف draft تراکنش حذف نکرد
    }

    /* ============ ۳ — اقساط overdue با Scheduler + مانده ============ */

    public function test_installments_marked_overdue_by_scheduler_with_correct_remaining(): void
    {
        // قرارداد تازه بدون پرداخت اولیه — اقساط کامل (سفارش به وضعیت پیش‌فاکتور ارسال‌شده می‌رود)
        $order = app(OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری اقساط', 'mobile' => '09361117002'], $this->product, 1);
        $order->update(['status' => 'quotation_sent']);
        $contract = app(ContractService::class)->createFromOrder($order->fresh(), [], $this->admin);
        app(ContractService::class)->sign($contract, $this->admin);
        $contract = $contract->fresh();

        // سه قسط: ۱۰۰م گذشته / ۲۰۰م امروز / ۱۰۰م آینده (جمع = ۴۰۰م)
        app(ContractService::class)->createInstallments($contract, [
            ['due_date' => now()->subDays(10)->toDateString(), 'amount' => 100_000_000],
            ['due_date' => today()->toDateString(), 'amount' => 200_000_000],
            ['due_date' => now()->addDays(30)->toDateString(), 'amount' => 100_000_000],
        ]);

        // قسط اول پرداخت و تأیید می‌شود — ثبت روی سفارش قرارداددار → اتصال خودکار به قرارداد
        $pay = app(PaymentService::class)->register([
            'order_id' => $order->id, 'installment_id' => PaymentInstallment::where('contract_id', $contract->id)->where('number', 1)->value('id'),
            'amount' => 100_000_000, 'method' => 'bank_transfer',
        ], $this->admin);
        $this->assertEquals($contract->id, $pay->contract_id, 'پرداخت روی سفارش قرارداددار باید به قرارداد متصل شود');
        app(PaymentService::class)->confirm($pay, $this->finance);
        $this->assertEquals('paid', PaymentInstallment::where('contract_id', $contract->id)->where('number', 1)->value('status'));

        // Scheduler: قسط سوم (آینده) دست‌نخورده؛ قسط دوم امروز — هنوز overdue نمی‌شود (due_date < today شرط است)
        $this->artisan('sales:mark-overdue-installments');
        // قسط دوم را با موعد گذشته شبیه‌سازی می‌کنیم تا گذار overdue پوشش داده شود
        PaymentInstallment::where('contract_id', $contract->id)->where('number', 2)->update(['due_date' => now()->subDay()->toDateString()]);
        $this->artisan('sales:mark-overdue-installments');

        $inst2 = PaymentInstallment::where('contract_id', $contract->id)->where('number', 2)->first();
        $inst3 = PaymentInstallment::where('contract_id', $contract->id)->where('number', 3)->first();
        $this->assertEquals('overdue', $inst2->status);
        $this->assertEquals('unpaid', $inst3->status);

        // اعلان به مدیر مالی — بدون تکرار در اجرای مجدد
        $notifCount = fn () => \Illuminate\Notifications\DatabaseNotification::query()
            ->where('data->installment_id', $inst2->id)->count();
        $this->artisan('sales:mark-overdue-installments');
        $this->artisan('sales:mark-overdue-installments');
        $this->assertEquals(1, $notifCount(), 'برای هر قسط فقط یک اعلان باید ارسال شود');

        /* مانده قرارداد = کل − وصولی confirmed */
        $received = (int) $contract->payments()->where('status', 'confirmed')->sum('amount');
        $remaining = $contract->total_amount - $received;
        $this->assertEquals(400_000_000 - 100_000_000, $remaining); // ۳۰۰م
        $this->assertEquals(100_000_000 + 200_000_000,              // قسط‌های پرداخت‌نشده
            PaymentInstallment::where('contract_id', $contract->id)->whereIn('status', ['unpaid', 'overdue'])->sum('amount'));
    }

    /* ============ payout — تسویه برداشت → هزینه دفتر کل ============ */

    public function test_withdrawal_settlement_generates_payout_expense_transaction(): void
    {
        $marketer = $this->marketer;
        $wallet = \App\Models\Wallet::create(['user_id' => $marketer->id, 'balance' => 500_000, 'status' => 'active']);
        $withdrawal = WithdrawalRequest::create([
            'code' => 'WD-TEST-0001', 'user_id' => $marketer->id,
            'wallet_id' => $wallet->id,
            'amount' => 500_000, 'status' => 'approved', 'bank_info' => 'IR000000000000000000000001',
        ]);

        app(WithdrawalService::class)->markPaid($withdrawal, 'TR-987654', $this->finance);

        $this->assertDatabaseHas('financial_transactions', [
            'ref_type' => 'payout', 'ref_id' => $withdrawal->id, 'type' => 'expense', 'amount' => 500_000,
        ]);
        // idempotent — اجرای مجدد تولید تکراری نمی‌کند
        app(FinanceService::class)->ensureSourceTransaction('payout', $withdrawal->id, FinancialType::Expense, 500_000, 'x', now());
        $this->assertEquals(1, FinancialTransaction::where('ref_type', 'payout')->where('ref_id', $withdrawal->id)->count());
    }

    /* ============ ۴ — CSV با مجوز export و scope درست ============ */

    public function test_csv_export_requires_permission_and_contains_only_visible_data(): void
    {
        [$order, $contract] = $this->contractWithAttribution();

        $csvUrl = route('admin.finance.reports.export', ['year' => (int) \Morilog\Jalali\Jalalian::fromDateTime(now())->format('Y')]);

        // بدون مجوز export → 403
        $this->actingAs($this->tech)->get($csvUrl)->assertForbidden();
        // مشتری → 403
        $this->actingAs(User::where('mobile', '09120000010')->firstOrFail())->get($csvUrl)->assertForbidden();

        $response = $this->actingAs($this->finance)->get($csvUrl);
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('مبلغ (ریال)', $content);
        $this->assertStringContainsString('وصولی پرداخت', $content);
        $this->assertStringContainsString('150000000', $content);

        // تکرار رکورد — append-only، بدون حذف: تعداد خطوط دیتا = تعداد تراکنش‌ها + هدر
        $dataRows = count(preg_split('/\r\n|\r|\n/', trim($content))) - 1;
        $this->assertEquals(FinancialTransaction::count(), $dataRows);
    }

    public function test_transactions_ledger_page_is_finance_only_and_costs_are_project_scoped(): void
    {
        $project = Project::create(['code' => 'PRJ-TST-0001', 'title' => 'پروژه تست هزینه', 'manager_id' => $this->tech->id, 'start_date' => today(), 'status' => 'in_progress', 'progress_percent' => 0, 'priority' => 'medium']);
        $category = FinancialCategory::where('type', 'expense')->whereNull('parent_id')->firstOrFail();
        $cost = ProjectCost::create(['project_id' => $project->id, 'category_id' => $category->id, 'title' => 'هزینه تست', 'amount' => 25_000_000, 'spent_at' => today(), 'cost_type' => 'direct', 'billable_to_customer' => false, 'approved_by' => $this->finance->id]);

        // دفتر کل فقط مالی/مدیرکل
        $this->actingAs($this->tech)->get(route('admin.finance.transactions.index'))->assertForbidden();
        $this->actingAs($this->finance)->get(route('admin.finance.transactions.index'))->assertOk();

        // هزینه‌ها: مدیر فنی فقط خوشه پروژه خودش
        $this->actingAs($this->tech)->get(route('admin.costs.index'))
            ->assertOk()->assertSee($cost->title);
        // و پروژه متصل
        $this->actingAs($this->tech)->get(route('admin.projects.show', $project))
            ->assertOk()->assertSee('هزینه‌های پروژه');
    }

    /* ============ ۵ — اعداد داشبورد مدیر کل = کوئری مستقیم ============ */

    public function test_management_dashboard_numbers_match_direct_db_queries(): void
    {
        [$order, $contract] = $this->contractWithAttribution();
        $this->settleCommissions($order);

        $response = $this->actingAs($this->admin)->get(route('admin.management-dashboard'));
        $response->assertOk();

        $sections = $response->viewData('sections');
        $this->assertArrayHasKey('sales', $sections);
        $this->assertArrayHasKey('marketing', $sections);
        $this->assertArrayHasKey('finance', $sections);
        $this->assertArrayHasKey('tech', $sections);
        $this->assertArrayHasKey('support', $sections);

        /* فروش — مقایسه با کوئری مستقیم */
        $dbReceived = (int) Payment::where('status', 'confirmed')->sum('amount');
        $tiles = collect($sections['sales']['tiles'])->pluck('value', 'label');
        $this->assertEquals($dbReceived, $tiles['وصولی کل (تأییدشده)']);

        /* مالی — درآمد/هزینه این ماه شمسی از دفتر کل */
        [$from, $to] = FinanceService::jalaliRange(
            (int) \Morilog\Jalali\Jalalian::fromDateTime(now())->format('Y'),
            (int) \Morilog\Jalali\Jalalian::fromDateTime(now())->format('n'),
        );
        $dbIncome = (int) FinancialTransaction::where('type', 'income')->whereBetween('occurred_at', [$from, $to->copy()->endOfDay()])->sum('amount');
        $dbExpense = (int) FinancialTransaction::where('type', 'expense')->whereBetween('occurred_at', [$from, $to->copy()->endOfDay()])->sum('amount');
        $finTiles = collect($sections['finance']['tiles'])->pluck('value', 'label');
        $this->assertEquals($dbIncome, $finTiles['درآمد این ماه (شمسی)']);
        $this->assertEquals($dbExpense, $finTiles['هزینه این ماه (شمسی)']);
        $this->assertEquals($dbIncome - $dbExpense, $finTiles['سود این ماه (شمسی)']);

        /* پورسانت قابل پرداخت */
        $dbPayable = (int) Commission::where('status', 'payable')->sum('amount');
        $this->assertEquals($dbPayable, $finTiles['پورسانت قابل پرداخت'] ?? collect($sections['marketing']['tiles'])->pluck('value', 'label')['پورسانت قابل پرداخت']);

        /* مطالبات = Σ(کل قرارداد فعال − وصولی) */
        $dbReceivable = Contract::where('status', 'active')->get()
            ->sum(fn ($c) => max(0, $c->total_amount - $c->payments()->where('status', 'confirmed')->sum('amount')));
        $this->assertEquals($dbReceivable, $finTiles['مطالبات قراردادهای فعال']);
    }

    /* ============ ۶ — append-only: بدون مسیر حذف مالی ============ */

    public function test_financial_transactions_have_no_delete_route_and_report_never_loses_rows(): void
    {
        // هیچ مسیر DELETE برای دفتر کل تعریف نشده است
        $deleteRoutes = collect(\Illuminate\Support\Facades\Route::getRoutes())
            ->filter(fn ($r) => str_starts_with($r->getName() ?? '', 'admin.finance.transactions.'))
            ->filter(fn ($r) => in_array('DELETE', $r->methods(), true));
        $this->assertCount(0, $deleteRoutes, 'دفتر کل باید append-only باشد');

        [$order, $contract] = $this->contractWithAttribution();
        $before = FinancialTransaction::count();
        $this->assertGreaterThan(0, $before);

        // گزارش مالی رندر می‌شود؛ هیچ رکوردی از دست نمی‌رود
        $this->actingAs($this->finance)->get(route('admin.finance.reports'))->assertOk();
        $this->actingAs($this->finance)->get(route('admin.finance.transactions.index'))->assertOk();
        $this->assertEquals($before, FinancialTransaction::count());
    }

    /* ============ دسته‌های مالی ============ */

    public function test_category_rules_parent_type_and_used_category_not_deletable(): void
    {
        $fin = app(FinanceService::class);
        $income = $fin->createCategory(null, 'فروش اقلام فیزیکی', FinancialType::Income);
        $expense = $fin->createCategory(null, 'اجاره دفتر', FinancialType::Expense);

        // والد باید هم‌نوع باشد
        try {
            $fin->createCategory($income->id, 'زیر هزینه', FinancialType::Expense);
            $this->fail('والد ناهم‌نوع باید رد شود');
        } catch (\Illuminate\Validation\ValidationException) {
        }

        $child = $fin->createCategory($expense->id, 'قسط اجاره', FinancialType::Expense);

        // دسته استفاده‌شده (دارای فرزند) حذف نمی‌شود
        try {
            $fin->deleteCategory($expense);
            $this->fail('حذف دسته دارای زیردسته باید مسدود باشد');
        } catch (\Illuminate\Validation\ValidationException) {
        }

        // دسته دستی → تراکنش → حذف مسدود
        $fin->recordManualTransaction(FinancialType::Expense, $child->id, 1_000_000, 'قسط خرداد', now(), null, $this->finance);
        try {
            $fin->deleteCategory($child);
            $this->fail('حذف دسته دارای تراکنش باید مسدود باشد');
        } catch (\Illuminate\Validation\ValidationException) {
        }

        // دسته بلااستفاده حذف می‌شود
        $tmp = $fin->createCategory(null, 'موقت', FinancialType::Income);
        $fin->deleteCategory($tmp);
        $this->assertDatabaseMissing('financial_categories', ['id' => $tmp->id]);

        // ویرایش متادیتای تراکنش دستی — مبلغ تغییرناپذیر
        $tx = FinancialTransaction::whereNull('ref_type')->firstOrFail();
        $fin->updateManualTransaction($tx, 'عنوان اصلاح‌شده', $child->id, 'یادداشت', $this->admin);
        $this->assertEquals(1_000_000, $tx->fresh()->amount);

        // تراکنش منبع‌دار ویرایش نمی‌شود — رکورد خودکار با ref_type منبع‌دار
        $auto = FinancialTransaction::create([
            'type' => FinancialType::Income, 'category_id' => null, 'amount' => 250_000,
            'occurred_at' => now(), 'ref_type' => 'payment', 'ref_id' => 999,
            'title' => 'وصولی نمونه', 'created_by' => $this->admin->id,
        ]);
        try {
            $fin->updateManualTransaction($auto, 'هک', null, null, $this->admin);
            $this->fail('تراکنش منبع‌دار باید تغییرناپذیر باشد');
        } catch (\Illuminate\Validation\ValidationException) {
        }
    }
}
