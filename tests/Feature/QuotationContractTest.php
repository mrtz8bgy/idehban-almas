<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\QuotationStatus;
use App\Models\Contract;
use App\Models\PaymentInstallment;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationContractTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manager;
    protected User $agent;
    protected \App\Models\Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->manager = User::where('mobile', '09120000001')->firstOrFail();
        $this->agent = User::where('mobile', '09120000002')->firstOrFail();

        $product = \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail();
        $this->order = app(\App\Services\Sales\OrderService::class)->createFromPublicSite(
            ['full_name' => 'مشتری پیش‌فاکتور', 'mobile' => '09351113001'],
            $product,
            1
        );
    }

    /* ---------------- پیش‌فاکتور ---------------- */

    public function test_quotation_versions_increase(): void
    {
        $this->actingAs($this->manager)
            ->post(route('admin.quotations.store'), [
                'order_id'   => $this->order->id,
                'valid_days' => 7,
            ])
            ->assertRedirect();

        $first = Quotation::latest('id')->firstOrFail();
        $this->assertEquals(1, $first->version);
        $this->assertMatchesRegularExpression('/^QTN-\d{4}-\d{4}$/', $first->code);
        $this->assertEquals(400_000_000, $first->total); // Snapshot از اقلام سفارش
        $this->assertEquals(QuotationStatus::Draft, $first->status);

        $this->post(route('admin.quotations.store'), [
            'order_id'   => $this->order->id,
            'valid_days' => 14,
            'note'       => 'نسخه تجدیدنظر‌شده',
        ])->assertRedirect();

        $second = Quotation::latest('id')->firstOrFail();
        $this->assertEquals(2, $second->version);
    }

    public function test_send_updates_order_status_and_accept_flow(): void
    {
        $this->actingAs($this->manager)
            ->post(route('admin.quotations.store'), ['order_id' => $this->order->id, 'valid_days' => 7])
            ->assertRedirect();

        $quotation = Quotation::latest('id')->firstOrFail();

        // پذیرش از حالت پیش‌نویس رد می‌شود
        $this->post(route('admin.quotations.accept', $quotation))
            ->assertSessionHasErrors('quotation');

        $this->post(route('admin.quotations.send', $quotation))->assertRedirect();

        $this->assertEquals(QuotationStatus::Sent, $quotation->fresh()->status);
        $this->assertEquals(OrderStatus::QuotationSent, $this->order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $this->order->id,
            'to_status' => 'quotation_sent',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'quotation.sent']);

        $this->post(route('admin.quotations.accept', $quotation))->assertRedirect();
        $this->assertEquals(QuotationStatus::Accepted, $quotation->fresh()->status);
    }

    public function test_agent_cannot_send_quotation(): void
    {
        $quotation = app(\App\Services\Sales\QuotationService::class)->create($this->order, null, 7, $this->manager);

        $this->actingAs($this->agent)
            ->post(route('admin.quotations.send', $quotation))
            ->assertForbidden();

        $this->assertEquals(QuotationStatus::Draft, $quotation->fresh()->status);
    }

    public function test_reject_records_status(): void
    {
        $quotation = app(\App\Services\Sales\QuotationService::class)->create($this->order, null, 7, $this->manager);
        $quotation->update(['status' => QuotationStatus::Sent]);

        $this->actingAs($this->manager)
            ->post(route('admin.quotations.reject', $quotation), ['note' => 'قیمت بالا'])
            ->assertRedirect();

        $this->assertEquals(QuotationStatus::Rejected, $quotation->fresh()->status);
    }

    /* ---------------- قرارداد ---------------- */

    public function test_contract_blocked_before_quotation_or_payment(): void
    {
        $this->actingAs($this->manager)
            ->post(route('admin.contracts.store'), [
                'order_id' => $this->order->id, // status = under_review
                'title'    => 'قرارداد زودهنگام',
            ])
            ->assertSessionHasErrors('contract');

        $this->assertEquals(0, Contract::count());
    }

    public function test_contract_created_with_items_snapshot_and_sign_flows_to_order(): void
    {
        // سفارش را به وضعیت پیش‌فاکتور ارسال‌شده برسان
        $this->order->update(['status' => OrderStatus::QuotationSent->value]);

        $this->actingAs($this->manager)
            ->post(route('admin.contracts.store'), [
                'order_id'      => $this->order->id,
                'title'         => 'قرارداد فروشگاه اینترنتی',
                'payment_terms' => 'سه قسط ماهانه',
                'start_date'    => now()->toDateString(),
            ])
            ->assertRedirect();

        $contract = Contract::latest('id')->firstOrFail();
        $this->assertMatchesRegularExpression('/^CTR-\d{4}-\d{4}$/', $contract->code);
        $this->assertEquals(\App\Enums\ContractStatus::AwaitingSignature, $contract->status);
        $this->assertEquals(400_000_000, $contract->total_amount);
        // عنوان قلم قرارداد از Snapshot سفارش ساخته شده (محصول + پلن)
        $this->assertStringContainsString('فروشگاه اینترنتی وردپرسی', $contract->items->first()->title);
        $this->assertStringContainsString('اقتصادی', $contract->items->first()->title);

        // امضا
        $this->post(route('admin.contracts.sign', $contract))->assertRedirect();

        $this->assertEquals(\App\Enums\ContractStatus::Active, $contract->fresh()->status);
        $this->assertNotNull($contract->fresh()->signed_at);
        $this->assertEquals(OrderStatus::ContractSigned, $this->order->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'contract.signed']);
    }

    public function test_installments_can_be_added_with_toman_amounts(): void
    {
        $this->order->update(['status' => OrderStatus::QuotationSent->value]);

        $contract = app(\App\Services\Sales\ContractService::class)->createFromOrder(
            $this->order,
            ['title' => 'قرارداد اقساطی'],
            $this->manager
        );

        $this->actingAs($this->manager)
            ->post(route('admin.contracts.installments', $contract), [
                'rows' => [
                    ['due_date' => now()->addDays(30)->toDateString(), 'amount' => '10000000'],
                    ['due_date' => now()->addDays(60)->toDateString(), 'amount' => '15000000'],
                ],
            ])
            ->assertRedirect();

        $rows = PaymentInstallment::where('contract_id', $contract->id)->orderBy('number')->get();
        $this->assertCount(2, $rows);
        $this->assertEquals([1, 2], $rows->pluck('number')->all());
        $this->assertEquals(100_000_000, $rows[0]->amount); // ریال
        $this->assertEquals(150_000_000, $rows[1]->amount);
        $this->assertEquals('unpaid', $rows[0]->status);
    }

    public function test_horizontally_other_agent_cannot_view_contract(): void
    {
        $this->order->update(['status' => OrderStatus::QuotationSent->value]);
        $contract = app(\App\Services\Sales\ContractService::class)->createFromOrder(
            $this->order, ['title' => 'قرارداد X'], $this->manager
        );

        $this->actingAs($this->agent)
            ->get(route('admin.contracts.show', $contract))
            ->assertForbidden();
    }

    public function test_finance_manager_can_view_contract(): void
    {
        $this->order->update(['status' => OrderStatus::QuotationSent->value]);
        $contract = app(\App\Services\Sales\ContractService::class)->createFromOrder(
            $this->order, ['title' => 'قرارداد Y'], $this->manager
        );

        $finance = User::where('mobile', '09120000008')->firstOrFail(); // مدیر مالی
        $this->actingAs($finance)
            ->get(route('admin.contracts.show', $contract))
            ->assertOk();
    }
}
