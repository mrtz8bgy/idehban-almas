<?php

namespace Tests\Feature;

use App\Models\Attribution;
use App\Models\Commission;
use App\Models\CommissionRule;
use App\Models\Marketer;
use App\Models\Order;
use App\Models\ReferralVisit;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\WithdrawalRequest;
use App\Enums\CommissionStatus;
use App\Enums\WithdrawalStatus;
use App\Services\Mlm\AttributionService;
use App\Services\Sales\OrderService;
use App\Services\Sales\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MlmTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $marketing;
    protected User $finance;
    protected User $marketer;   // ریشه شبکه — کاربر ۰۴
    protected User $child;      // فرزند بازاریاب — کاربر ۱۱
    protected \App\Models\Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin     = User::where('mobile', '09120000000')->firstOrFail();
        $this->marketing = User::where('mobile', '09120000003')->firstOrFail(); // مدیر بازاریابی
        $this->finance   = User::where('mobile', '09120000008')->firstOrFail(); // مدیر مالی
        $this->marketer  = User::where('mobile', '09120000004')->firstOrFail(); // بازاریاب (ریشه)
        $this->child     = User::where('mobile', '09120000011')->firstOrFail(); // فرزند دمو

        $this->product = \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail();
    }

    protected function marketerOf(User $user): Marketer
    {
        return Marketer::where('user_id', $user->id)->firstOrFail();
    }

    protected function makeOrderFromSite(?string $ref = null): Order
    {
        $payload = ['full_name' => 'مشتری MLM', 'mobile' => '09361114001'];
        if ($ref) {
            $payload['ref'] = $ref;
        }

        return app(OrderService::class)->createFromPublicSite($payload, $this->product, 1);
    }

    protected function confirmPayment(Order $order, int $amountRial = 400_000_000)
    {
        $payment = app(PaymentService::class)->register([
            'order_id' => $order->id,
            'amount'   => $amountRial,
            'method'   => 'bank_transfer',
        ], $this->admin);

        app(PaymentService::class)->confirm($payment, $this->finance);

        return $payment;
    }

    /* ==================== لینک، بازدید و انتساب ==================== */

    public function test_short_referral_link_logs_visit_and_sets_cookie(): void
    {
        $code = $this->marketerOf($this->marketer)->code;

        $this->get("/r/{$code}")
            ->assertRedirect(route('public.home'))
            ->assertCookie('ref_code');

        $this->assertDatabaseHas('referral_visits', ['code' => $code]);
    }

    public function test_ref_query_on_public_page_captures_session_and_visit(): void
    {
        $code = $this->marketerOf($this->marketer)->code;

        $this->get('/order/wordpress-shop?ref='.$code)
            ->assertOk()
            ->assertSessionHas('referral_code', $code);

        $this->assertDatabaseHas('referral_visits', ['code' => $code]);
    }

    public function test_invalid_ref_is_ignored(): void
    {
        $this->get('/order/wordpress-shop?ref=DROP%20TABLE%20users')->assertOk();
        $this->assertDatabaseCount('referral_visits', 0);
    }

    public function test_public_order_with_marketer_ref_creates_attribution(): void
    {
        $code = $this->marketerOf($this->marketer)->code;
        $order = $this->makeOrderFromSite($code);

        $this->assertEquals($code, $order->ref_code);
        $this->assertEquals($this->marketer->id, $order->marketer_user_id);

        $attribution = Attribution::where('order_id', $order->id)->first();
        $this->assertNotNull($attribution);
        $this->assertEquals($this->marketerOf($this->marketer)->id, $attribution->marketer_id);
        $this->assertEquals('attributed', $attribution->status);
        $this->assertEquals($order->attribution_id, $attribution->id);
    }

    public function test_campaign_ref_still_works_without_marketer(): void
    {
        $order = $this->makeOrderFromSite('NOWRUZ1405');

        $this->assertEquals('NOWRUZ1405', $order->ref_code);
        $this->assertNotNull($order->campaign_id);
        $this->assertNull($order->marketer_user_id);
        $this->assertNull(Attribution::where('order_id', $order->id)->first());
    }

    public function test_manual_attribute_creates_override_record(): void
    {
        $order = $this->makeOrderFromSite();

        $attribution = app(AttributionService::class)->manualAttribute(
            $order,
            $this->marketerOf($this->marketer),
            $this->marketing
        );

        $this->assertEquals('manual', $attribution->source);
        $this->assertEquals($this->marketing->id, $attribution->created_by);
        $this->assertEquals($this->marketerOf($this->marketer)->id, $attribution->marketer_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'attribution.overridden']);
    }

    /* ==================== موتور پورسانت ==================== */

    public function test_confirmed_payment_creates_direct_commission_with_snapshot(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);

        $commission = Commission::where('payment_id', $payment->id)->first();
        $this->assertNotNull($commission);
        $this->assertEquals(0, $commission->level);
        $this->assertEquals(400_000_000, $commission->base_amount);
        $this->assertEquals(10, $commission->rate);
        $this->assertEquals(40_000_000, $commission->amount);
        $this->assertMatchesRegularExpression('/^CM-\d{4}-\d{4}$/', $commission->code);
        $this->assertEquals(CommissionStatus::Pending, $commission->status);
        $this->assertNotNull($commission->hold_until);
        $this->assertStringContainsString($payment->code, $commission->reason);
        $this->assertNotNull($commission->rule_id);

        // انتساب قطعی شد
        $this->assertEquals('confirmed', Attribution::where('order_id', $order->id)->value('status'));
    }

    public function test_commission_calculation_is_idempotent_per_payment(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);

        // فراخوانی دوباره موتور برای همان پرداخت — نباید رکورد تکراری بسازد
        $engine = app(\App\Services\Mlm\CommissionEngine::class);
        $engine->calculateForPayment($payment->fresh());

        $this->assertEquals(1, Commission::where('payment_id', $payment->id)->count());
    }

    public function test_no_commission_for_order_without_attribution(): void
    {
        $order = $this->makeOrderFromSite();
        $this->confirmPayment($order);

        $this->assertDatabaseCount('commissions', 0);
    }

    public function test_multi_level_commissions_only_when_enabled(): void
    {
        // پیش‌فرض: غیرفعال
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $this->assertEquals(1, Commission::where('payment_id', $payment->id)->count());

        // فعال‌سازی تنظیم — از مسیر سرویس تنظیمات (به‌روزرسانی DB + کش)
        app(\App\Services\Core\SettingsService::class)->set('mlm_multi_level_enabled', true);
        \App\Models\CommissionRule::where('level', 1)->update(['is_active' => true]); // فعال‌سازی قاعده توسط مدیر

        $order2 = $this->makeOrderFromSite($this->marketerOf($this->child)->code);
        $payment2 = $this->confirmPayment($order2);

        // سطح ۰ (فرزند) + سطح ۱ (والد = بازاریاب ریشه)
        $this->assertEquals(2, Commission::where('payment_id', $payment2->id)->count());
        $level1 = Commission::where('payment_id', $payment2->id)->where('level', 1)->first();
        $this->assertNotNull($level1);
        $this->assertEquals($this->marketerOf($this->marketer)->id, $level1->marketer_id);
        $this->assertEquals(20_000_000, $level1->amount); // ۵٪ از ۴۰۰ میلیون ریال = ۲۰ میلیون ریال
    }

    public function test_hold_release_command_moves_pending_to_approved(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);

        $commission = Commission::where('payment_id', $payment->id)->first();
        $this->assertEquals(CommissionStatus::Pending, $commission->status);

        // قبل از پایان دوره — آزاد نمی‌شود
        \Illuminate\Support\Facades\Artisan::call('commission:release-holds');
        $this->assertEquals(CommissionStatus::Pending, $commission->fresh()->status);

        // پایان دوره نگه‌داشت
        $commission->update(['hold_until' => now()->subDay()]);
        \Illuminate\Support\Facades\Artisan::call('commission:release-holds');
        $this->assertEquals(CommissionStatus::Approved, $commission->fresh()->status);
    }

    public function test_finance_approve_credits_marketer_wallet(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $commission = Commission::where('payment_id', $payment->id)->first();
        $commission->update(['hold_until' => now()->subDay()]); // پایان نگه‌داشت
        app(\App\Services\Mlm\CommissionEngine::class)->releaseHolds();
        $commission->refresh();

        $this->actingAs($this->finance)
            ->post(route('admin.commissions.approve', $commission))
            ->assertRedirect();

        $commission->refresh();
        $this->assertEquals(CommissionStatus::Payable, $commission->status);
        $this->assertEquals($this->finance->id, $commission->approved_by);

        $wallet = Wallet::where('user_id', $this->marketer->id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals(40_000_000, $wallet->balance);

        $txn = WalletTransaction::where('wallet_id', $wallet->id)->first();
        $this->assertEquals('credit', $txn->direction);
        $this->assertEquals('commission_credit', $txn->type);
        $this->assertEquals(40_000_000, $txn->balance_after);
    }

    public function test_marketer_without_hold_end_cannot_be_approved(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $commission = Commission::where('payment_id', $payment->id)->first(); // هنوز معلق

        $this->actingAs($this->finance)
            ->post(route('admin.commissions.approve', $commission))
            ->assertSessionHasErrors();
    }

    public function test_only_finance_can_approve_commissions(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $commission = Commission::where('payment_id', $payment->id)->first();
        $commission->update(['hold_until' => now()->subDay()]);

        $this->actingAs($this->marketer)
            ->post(route('admin.commissions.approve', $commission))
            ->assertForbidden();
    }

    /* ==================== برگشت و ابطال ==================== */

    public function test_canceled_order_voids_attribution_and_returns_commission(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $commission = Commission::where('payment_id', $payment->id)->first();
        $commission->update(['hold_until' => now()->subDay()]);
        app(\App\Services\Mlm\CommissionEngine::class)->releaseHolds();
        $commission->refresh();

        // تأیید مالی → واریز به کیف پول
        app(\App\Services\Mlm\CommissionEngine::class)->approve($commission, $this->finance);
        $wallet = Wallet::where('user_id', $this->marketer->id)->first();
        $this->assertEquals(40_000_000, $wallet->balance);

        // لغو سفارش
        app(OrderService::class)->changeStatus($order, \App\Enums\OrderStatus::Canceled, 'انصراف مشتری', $this->admin);

        $commission->refresh();

        $commission->refresh();
        $this->assertEquals(CommissionStatus::Returned, $commission->status);

        $this->assertEquals('void', Attribution::where('order_id', $order->id)->value('status'));

        // برگشت وجه از کیف پول (ledger immutable — رکورد جدید reversal)
        $wallet->refresh();
        $this->assertEquals(0, $wallet->balance);
        $reversal = WalletTransaction::where('wallet_id', $wallet->id)->where('type', 'reversal')->first();
        $this->assertNotNull($reversal);
        $this->assertEquals('debit', $reversal->direction);
    }

    /* ==================== کیف پول و برداشت ==================== */

    public function test_wallet_recalc_rebuilds_balance_from_ledger(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $commission = Commission::where('payment_id', $payment->id)->first();
        $commission->update(['hold_until' => now()->subDay()]);
        app(\App\Services\Mlm\CommissionEngine::class)->releaseHolds();
        $commission->refresh();
        app(\App\Services\Mlm\CommissionEngine::class)->approve($commission, $this->finance);

        $wallet = Wallet::where('user_id', $this->marketer->id)->first();
        $wallet->update(['balance' => 999]); // خرابکاری فرضی
        $wallet->recalcBalance();

        $this->assertEquals(40_000_000, $wallet->balance);
    }

    public function test_withdrawal_full_flow_by_finance(): void
    {
        // شارژ کیف پول با پورسانت
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $commission = Commission::where('payment_id', $payment->id)->first();
        $commission->update(['hold_until' => now()->subDay()]);
        app(\App\Services\Mlm\CommissionEngine::class)->releaseHolds();
        $commission->refresh();
        app(\App\Services\Mlm\CommissionEngine::class)->approve($commission, $this->finance);

        $wallet = Wallet::where('user_id', $this->marketer->id)->first();
        $this->assertEquals(40_000_000, $wallet->balance); // ۴ میلیون تومان به ریال

        // درخواست برداشت کل مانده: ۴٫۰۰۰٫۰۰۰ تومان = ۴۰٫۰۰۰٫۰۰۰ ریال
        $this->actingAs($this->marketer)
            ->post(route('admin.withdrawals.store'), ['amount' => '4000000'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $request = WithdrawalRequest::where('user_id', $this->marketer->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^WD-\d{4}-\d{4}$/', $request->code);
        $this->assertEquals(40_000_000, $request->amount);
        $this->assertEquals(WithdrawalStatus::Pending, $request->status);
        $this->assertEquals(40_000_000, $wallet->fresh()->balance); // هنوز مسدود نشده

        // تأیید مالی → مسدودی وجه
        $this->actingAs($this->finance)
            ->post(route('admin.withdrawals.approve', $request))
            ->assertRedirect();
        $this->assertEquals(WithdrawalStatus::Approved, $request->fresh()->status);
        $this->assertEquals(0, $wallet->fresh()->balance);

        // در حال واریز
        $this->actingAs($this->finance)
            ->post(route('admin.withdrawals.processing', $request))
            ->assertRedirect();

        // ثبت تسویه بانکی
        $this->actingAs($this->finance)
            ->post(route('admin.withdrawals.paid', $request), ['bank_reference' => 'BNK-99881'])
            ->assertRedirect();

        $request->refresh();
        $this->assertEquals(WithdrawalStatus::Paid, $request->status);
        $this->assertEquals('BNK-99881', $request->bank_reference);
        $this->assertNotNull($request->paid_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'withdrawal.paid']);
    }

    public function test_withdrawal_below_minimum_is_rejected(): void
    {
        // شارژ کیف پول: ۲۰ میلیون ریال (۲ میلیون تومان)
        $wallet = app(\App\Services\Sales\WalletService::class)->ensureWallet($this->marketer);
        app(\App\Services\Sales\WalletService::class)->credit($wallet, 20_000_000, 'adjustment', 'Manual', null, 'شارژ آزمایشی', $this->finance);

        // حداقل برداشت ۱۰٫۰۰۰٫۰۰۰ ریال — درخواست ۵۰۰٫۰۰۰ تومان (۵ میلیون ریال) باید رد شود
        $this->actingAs($this->marketer)
            ->post(route('admin.withdrawals.store'), ['amount' => '500000'])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('withdrawal_requests', 0);
    }

    public function test_withdrawal_above_balance_is_rejected(): void
    {
        $this->actingAs($this->marketer)
            ->post(route('admin.withdrawals.store'), ['amount' => '50000000']) // کیف پول خالی
            ->assertSessionHasErrors('amount');
    }

    public function test_withdrawal_reject_and_cancel_paths(): void
    {
        $wallet = app(\App\Services\Sales\WalletService::class)->ensureWallet($this->marketer);
        app(\App\Services\Sales\WalletService::class)->credit($wallet, 20_000_000, 'adjustment', 'Manual', null, 'شارژ آزمایشی', $this->finance);

        $service = app(\App\Services\Sales\WithdrawalService::class);

        // لغو توسط درخواست‌دهنده
        $r1 = $service->request($this->marketer, 15_000_000, null);
        $this->actingAs($this->marketer)
            ->post(route('admin.withdrawals.cancel', $r1))
            ->assertRedirect();
        $this->assertEquals(WithdrawalStatus::Canceled, $r1->fresh()->status);

        // رد توسط مالی با دلیل
        $r2 = $service->request($this->marketer, 15_000_000, null);
        $this->actingAs($this->finance)
            ->post(route('admin.withdrawals.reject', $r2), ['reason' => 'اطلاعات بانکی ناقص است'])
            ->assertRedirect();
        $this->assertEquals(WithdrawalStatus::Rejected, $r2->fresh()->status);

        // مانده دست‌نخورده (مسدودی فقط در approve)
        $this->assertEquals(20_000_000, $wallet->fresh()->balance);
    }

    public function test_marketer_sees_only_own_commissions(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $commission = Commission::where('payment_id', $payment->id)->firstOrFail();

        $this->actingAs($this->child) // بازاریاب دیگر — پورسانت متعلق به او نیست
            ->get(route('admin.commissions.index'))
            ->assertOk()
            ->assertDontSee($commission->code);

        $this->actingAs($this->marketer) // صاحب پورسانت
            ->get(route('admin.commissions.index'))
            ->assertOk()
            ->assertSee($commission->code);
    }

    public function test_marketer_sees_only_own_wallet_in_admin_list(): void
    {
        $order = $this->makeOrderFromSite($this->marketerOf($this->marketer)->code);
        $payment = $this->confirmPayment($order);
        $commission = Commission::where('payment_id', $payment->id)->first();
        $commission->update(['hold_until' => now()->subDay()]);
        app(\App\Services\Mlm\CommissionEngine::class)->releaseHolds();
        $commission->refresh();
        app(\App\Services\Mlm\CommissionEngine::class)->approve($commission, $this->finance);

        // بازاریاب دیگر کیف پول دیگران را نمی‌بیند
        $this->actingAs($this->child)
            ->get(route('admin.wallets.index'))
            ->assertOk()
            ->assertDontSee($this->marketer->fullname);

        // مالی همه را می‌بیند
        $this->actingAs($this->finance)
            ->get(route('admin.wallets.index'))
            ->assertOk()
            ->assertSee($this->marketer->fullname);
    }

    public function test_qr_link_page_renders_for_marketer(): void
    {
        $this->actingAs($this->marketer)
            ->get(route('admin.my-links.index'))
            ->assertOk()
            ->assertSee('svg', false) // QR SVG درون صفحه
            ->assertSee($this->marketerOf($this->marketer)->code, false);
    }

    public function test_network_tree_scopes_for_marketer_and_manager(): void
    {
        $rootId = $this->marketerOf($this->marketer)->id;

        // بازاریاب فقط زیرمجموعه خودش را می‌بیند
        $this->actingAs($this->marketer)
            ->get(route('admin.network.index'))
            ->assertOk()
            ->assertSee($this->marketerOf($this->child)->code, false);

        // مدیر بازاریابی کل شبکه
        $this->actingAs($this->marketing)
            ->get(route('admin.network.index'))
            ->assertOk()
            ->assertSee('ALM-')
            ->assertSee($this->marketing->mobile);
    }

    public function test_permission_registry_includes_phase4_permissions(): void
    {
        $this->assertTrue(\App\Models\Permission::where('name', 'mlm.network.manage')->exists());
        $this->assertTrue(\App\Models\Permission::where('name', 'commission.calculation.approve')->exists());
        $this->assertTrue(\App\Models\Permission::where('name', 'wallet.adjustment.create')->exists());
        $this->assertTrue(\App\Models\Permission::where('name', 'withdrawal.request.pay')->exists());
    }
}
