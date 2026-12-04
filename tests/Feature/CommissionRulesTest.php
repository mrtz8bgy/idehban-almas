<?php

namespace Tests\Feature;

use App\Models\Commission;
use App\Models\FinancialCategory;
use App\Models\Product;
use App\Models\User;
use App\Services\Sales\OrderService;
use App\Services\Sales\PaymentService;
use App\Services\Sales\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| ورود اطلاعات اولیه شرکت — قوانین واقعی پورسانت مستقیم:
|  • پله‌های نرخ بر اساس تعداد فروش موفق ماه شمسی: ۱–۴ → ۱۰٪ · ۵–۱۰ → ۱۵٪ · ۱۱+ → ۲۵٪
|  • مبنای محاسبه = سود قابل تقسیم (وصولی − هزینه مستقیم تأییدشده) نه کل مبلغ قرارداد
|  • هر پول فقط یک‌بار پورسانت می‌خورد؛ برگشت، پایه را آزاد می‌کند
|  • پورسانت چندسطحی غیرفعال می‌ماند (درصدها در انتظار تعیین مدیر)
*/
class CommissionRulesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $finance;
    protected User $marketer;
    protected string $ref;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin    = User::where('mobile', '09120000000')->firstOrFail();
        $this->finance  = User::where('mobile', '09120000008')->firstOrFail();
        $this->marketer = User::where('mobile', '09120000004')->firstOrFail();
        $this->ref      = \App\Models\Marketer::where('user_id', $this->marketer->id)->value('code');
        $this->product  = Product::where('slug', 'wordpress-shop')->firstOrFail();
    }

    /** فروش با مبلغ کامل (بدون هزینه مستقیم) */
    protected function makeSale(int $amountRial = 400_000_000): \App\Models\Order
    {
        $order = app(OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری پورسانت '.$amountRial, 'mobile' => sprintf('0938%07d', random_int(0, 9999999)), 'ref' => $this->ref],
            $this->product, 1,
        );
        $pay = app(PaymentService::class)->register(['order_id' => $order->id, 'amount' => $amountRial, 'method' => 'cash'], $this->admin);
        app(PaymentService::class)->confirm($pay, $this->finance);

        return $order->fresh();
    }

    public function test_tier_rate_applies_from_the_sale_that_reaches_the_tier(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->makeSale();
        }

        $commissions = Commission::where('marketer_id', \App\Models\Marketer::where('user_id', $this->marketer->id)->value('id'))
            ->where('level', 0)->orderBy('id')->get();
        $this->assertCount(5, $commissions);

        // فروش‌های ۱ تا ۴ → پله اول (۱۰٪ × ۴۰۰م)
        foreach ($commissions->take(4) as $c) {
            $this->assertEquals(10, (float) $c->rate);
            $this->assertEquals(40_000_000, (int) $c->amount);
            $this->assertEquals(400_000_000, (int) $c->base_amount);
        }

        // فروش پنجم — همان فروشی که به پله دوم می‌رسد → ۱۵٪ (اعمال آینده‌نگر، بدون بازمحاسبه فروش‌های قبل)
        $fifth = $commissions->last();
        $this->assertEquals(15, (float) $fifth->rate);
        $this->assertEquals(60_000_000, (int) $fifth->amount);
        $this->assertStringContainsString('پله', $fifth->reason);

        // هیچ پورسانتی صرفاً بابت عضوگیری نیست — همه از فروش واقعیِ وصول‌شده
        $this->assertEquals(0, Commission::where('marketer_id', $commissions->first()->marketer_id)->where('level', '>', 0)->count());
    }

    public function test_commission_base_is_distributable_profit_not_full_contract(): void
    {
        $order = app(OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری سود قابل تقسیم', 'mobile' => '09385550001', 'ref' => $this->ref],
            $this->product, 1,
        );

        // هزینه مستقیم تأییدشده ۵۰م تومان (۵۰۰م ریال) قبل از تأیید پرداخت
        $category = FinancialCategory::where('title', 'هزینه پروژه')->firstOrFail();
        $cost = \App\Services\Finance\ProjectCostService::class;
        $projectCost = app($cost)->create([
            'order_id' => $order->id, 'category_id' => $category->id,
            'title' => 'سرور', 'amount' => 50_000_000, 'spent_at' => today(), 'cost_type' => 'direct',
        ], $this->admin);
        app($cost)->approve($projectCost, $this->finance);

        $pay = app(PaymentService::class)->register(['order_id' => $order->id, 'amount' => 400_000_000, 'method' => 'cash'], $this->admin);
        app(PaymentService::class)->confirm($pay, $this->finance);

        $commission = Commission::where('payment_id', $pay->id)->where('level', 0)->firstOrFail();
        $this->assertEquals(350_000_000, (int) $commission->base_amount, 'مبنا = ۴۰۰م وصولی − ۵۰م هزینه مستقیم');
        $this->assertEquals(35_000_000, (int) $commission->amount); // ۱۰٪ × سود قابل تقسیم
    }

    public function test_multi_payment_order_never_commissions_the_same_money_twice(): void
    {
        $order = app(OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری دو پرداخت', 'mobile' => '09385550002', 'ref' => $this->ref],
            $this->product, 1,
        );

        $category = FinancialCategory::where('title', 'هزینه پروژه')->firstOrFail();
        $cost = app(\App\Services\Finance\ProjectCostService::class)->create([
            'order_id' => $order->id, 'category_id' => $category->id,
            'title' => 'سرور', 'amount' => 50_000_000, 'spent_at' => today(), 'cost_type' => 'direct',
        ], $this->admin);
        app(\App\Services\Finance\ProjectCostService::class)->approve($cost, $this->finance);

        // پرداخت اول ۱۵۰م → پایه = ۱۵۰ − ۵۰ = ۱۰۰م → پورسانت ۱۰م
        $pay1 = app(PaymentService::class)->register(['order_id' => $order->id, 'amount' => 150_000_000, 'method' => 'cash'], $this->admin);
        app(PaymentService::class)->confirm($pay1, $this->finance);
        $c1 = Commission::where('payment_id', $pay1->id)->where('level', 0)->firstOrFail();
        $this->assertEquals(100_000_000, (int) $c1->base_amount);
        $this->assertEquals(10_000_000, (int) $c1->amount);

        // پرداخت دوم ۲۵۰م → پایه = ۴۰۰ − ۵۰ − ۱۰۰(مصرف‌شده) = ۲۵۰م → پورسانت ۲۵م
        $pay2 = app(PaymentService::class)->register(['order_id' => $order->id, 'amount' => 250_000_000, 'method' => 'cash'], $this->admin);
        app(PaymentService::class)->confirm($pay2, $this->finance);
        $c2 = Commission::where('payment_id', $pay2->id)->where('level', 0)->firstOrFail();
        $this->assertEquals(250_000_000, (int) $c2->base_amount);
        $this->assertEquals(25_000_000, (int) $c2->amount);

        // جمع پورسانت سفارش = ۱۰٪ × (۴۰۰م − ۵۰م) — همان پول دوباره محاسبه نشد
        $this->assertEquals(35_000_000, Commission::where('order_id', $order->id)->where('level', 0)->sum('amount'));
    }

    public function test_multi_level_commission_stays_disabled_and_rates_await_manager(): void
    {
        $this->makeSale();

        $this->assertFalse((bool) setting('mlm_multi_level_enabled'), 'چندسطحی باید غیرفعال بماند');
        $this->assertEquals(0, \DB::table('commission_rules')->where('level', '>', 0)->where('is_active', true)->count());

        // پله‌های مستقیم در تنظیمات ثبت شده‌اند
        $tiers = json_decode(setting('direct_commission_tiers'), true);
        $this->assertEquals([1, 4, 10], [$tiers[0]['min'], $tiers[0]['max'], $tiers[0]['rate']]);
        $this->assertEquals([5, 10, 15], [$tiers[1]['min'], $tiers[1]['max'], $tiers[1]['rate']]);
        $this->assertEquals([11, 25], [$tiers[2]['min'], $tiers[2]['rate']]);
    }
}
