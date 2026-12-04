<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\PaymentInstallment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $agent;
    protected User $finance;
    protected \App\Models\Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->agent = User::where('mobile', '09120000002')->firstOrFail();
        $this->finance = User::where('mobile', '09120000008')->firstOrFail(); // مدیر مالی

        $product = \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail();
        $this->order = app(\App\Services\Sales\OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری پرداخت', 'mobile' => '09351114001'],
            $product,
            1 // ۴۰۰ میلیون ریال
        );
    }

    protected function registerPayment(int $amountRial, User $actor, array $extra = [])
    {
        return app(\App\Services\Sales\PaymentService::class)->register(
            array_merge([
                'order_id' => $this->order->id,
                'amount'   => $amountRial,
                'method'   => 'bank_transfer',
            ], $extra),
            $actor
        );
    }

    /* ---------------- ثبت ---------------- */

    public function test_payment_is_registered_as_pending(): void
    {
        $payment = $this->registerPayment(100_000_000, $this->agent);

        $this->assertEquals(PaymentStatus::Pending, $payment->status);
        $this->assertMatchesRegularExpression('/^PAY-\d{4}-\d{4}$/', $payment->code);
        $this->assertNull($payment->confirmed_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.registered']);
    }

    public function test_payment_requires_order_or_contract(): void
    {
        $this->actingAs($this->agent)
            ->post(route('admin.payments.store'), [
                'amount' => '10000000',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('order_id');
    }

    public function test_payment_for_canceled_order_is_blocked(): void
    {
        $this->order->update(['status' => OrderStatus::Canceled->value, 'canceled_at' => now()]);

        $this->actingAs($this->agent)
            ->post(route('admin.payments.store'), [
                'order_id' => $this->order->id,
                'amount'   => '10000000',
                'method'   => 'cash',
            ])
            ->assertSessionHasErrors('order_id');

        $this->assertEquals(0, \App\Models\Payment::count());
    }

    /* ---------------- تأیید ---------------- */

    public function test_agent_cannot_confirm_payment(): void
    {
        $payment = $this->registerPayment(100_000_000, $this->agent);

        $this->actingAs($this->agent)
            ->post(route('admin.payments.confirm', $payment))
            ->assertForbidden();

        $this->assertEquals(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_confirm_sets_partially_paid_then_paid(): void
    {
        $first = $this->registerPayment(100_000_000, $this->agent);
        $second = $this->registerPayment(300_000_000, $this->agent);

        $this->actingAs($this->finance)->post(route('admin.payments.confirm', $first))->assertRedirect();

        $this->assertEquals(PaymentStatus::Confirmed, $first->fresh()->status);
        $this->assertEquals($this->finance->id, $first->fresh()->confirmed_by);
        $this->assertEquals(OrderStatus::PartiallyPaid, $this->order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $this->order->id, 'to_status' => 'partially_paid',
        ]);

        $this->actingAs($this->finance)->post(route('admin.payments.confirm', $second))->assertRedirect();
        $this->assertEquals(OrderStatus::Paid, $this->order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $this->order->id, 'to_status' => 'paid',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.confirmed']);
    }

    public function test_confirm_cannot_run_twice(): void
    {
        $payment = $this->registerPayment(100_000_000, $this->agent);
        $this->actingAs($this->finance)->post(route('admin.payments.confirm', $payment))->assertRedirect();

        $this->actingAs($this->finance)
            ->post(route('admin.payments.confirm', $payment))
            ->assertSessionHasErrors('payment');

        $this->assertEquals(1, \App\Models\Payment::where('code', $payment->code)->where('status', 'confirmed')->count());
    }

    public function test_reject_flow_blocks_confirmation(): void
    {
        $payment = $this->registerPayment(100_000_000, $this->agent);

        $this->actingAs($this->finance)
            ->post(route('admin.payments.reject', $payment), ['note' => 'فیش نامعتبر'])
            ->assertRedirect();

        $this->assertEquals(PaymentStatus::Rejected, $payment->fresh()->status);
        $this->assertEquals(OrderStatus::UnderReview, $this->order->fresh()->status); // وضعیت سفارش ثابت

        $this->post(route('admin.payments.confirm', $payment))
            ->assertSessionHasErrors('payment');
    }

    /* ---------------- اقساط ---------------- */

    public function test_confirming_installment_payment_marks_it_paid(): void
    {
        $contract = app(\App\Services\Sales\ContractService::class)->createFromOrder(
            tap($this->order)->update(['status' => OrderStatus::QuotationSent->value]),
            ['title' => 'قرارداد قسطی'],
            $this->admin
        );
        app(\App\Services\Sales\ContractService::class)->createInstallments($contract, [
            ['due_date' => now()->addDays(30)->toDateString(), 'amount' => 200_000_000],
        ]);
        $installment = PaymentInstallment::where('contract_id', $contract->id)->firstOrFail();

        $payment = $this->registerPayment(200_000_000, $this->agent, ['installment_id' => $installment->id]);
        $this->actingAs($this->admin)->post(route('admin.payments.confirm', $payment))->assertRedirect();

        $installment->refresh();
        $this->assertEquals('paid', $installment->status);
        $this->assertEquals($payment->id, $installment->payment_id);
    }

    /* ---------------- وضعیت سفارش پس از تأیید ---------------- */

    public function test_signed_contract_order_does_not_regress_on_late_confirmation(): void
    {
        $payment = $this->registerPayment(400_000_000, $this->agent);

        // سفارش به قرارداد امضا‌شده رسیده
        $this->order->update(['status' => OrderStatus::ContractSigned->value]);

        $this->actingAs($this->finance)->post(route('admin.payments.confirm', $payment))->assertRedirect();

        $this->assertEquals(OrderStatus::ContractSigned, $this->order->fresh()->status); // تغییر نکند
    }

    /* ---------------- دسترسی افقی ---------------- */

    public function test_other_agent_cannot_view_foreign_payment(): void
    {
        $payment = $this->registerPayment(100_000_000, $this->admin);

        $otherAgent = User::firstOrCreate(
            ['mobile' => '09350111333'],
            ['fullname' => 'کارشناس سوم', 'password' => 'Passw0rd123', 'status' => 'active']
        );
        $role = \App\Models\Role::where('name', 'sales-agent')->first();
        $otherAgent->roles()->sync([$role->id]);

        $this->actingAs($otherAgent)
            ->get(route('admin.payments.show', $payment))
            ->assertForbidden();
    }
}
