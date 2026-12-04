<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ProductPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manager;
    protected User $agent;
    protected User $otherAgent;
    protected Customer $ownCustomer;
    protected Customer $otherCustomer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->manager = User::where('mobile', '09120000001')->firstOrFail();
        $this->agent = User::where('mobile', '09120000002')->firstOrFail();

        $this->otherAgent = User::firstOrCreate(
            ['mobile' => '09350111222'],
            ['fullname' => 'کارشناس دوم', 'password' => 'Passw0rd123', 'status' => 'active']
        );
        $role = \App\Models\Role::where('name', 'sales-agent')->first();
        $this->otherAgent->roles()->sync([$role->id]);

        $this->ownCustomer = Customer::create([
            'code' => 'CUST-2026-7001', 'type' => 'individual',
            'display_name' => 'مشتری کارشناس', 'mobile' => '09351110001',
            'owner_user_id' => $this->agent->id,
        ]);
        $this->otherCustomer = Customer::create([
            'code' => 'CUST-2026-7002', 'type' => 'individual',
            'display_name' => 'مشتری کارشناس دوم', 'mobile' => '09351110002',
            'owner_user_id' => $this->otherAgent->id,
        ]);
    }

    protected function createOrder(Customer $customer, ?int $planId = null): Order
    {
        $product = \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail();

        return app(\App\Services\Sales\OrderService::class)->createFromPublicSite(
            ['full_name' => $customer->display_name, 'mobile' => $customer->mobile],
            $product,
            $planId
        );
    }

    /* ---------------- ثبت دستی ---------------- */

    public function test_agent_can_create_manual_order_for_own_customer(): void
    {
        $product = \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail();

        $this->actingAs($this->agent)
            ->post(route('admin.orders.store'), [
                'customer_id' => $this->ownCustomer->id,
                'product_id'  => $product->id,
                'note'        => 'سفارش تلفنی',
            ])
            ->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertEquals('admin', $order->source);
        $this->assertEquals($this->agent->id, $order->registered_by);
        $this->assertEquals(400_000_000, $order->final_amount);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.created']);
    }

    /* ---------------- Snapshot قیمت ---------------- */

    public function test_order_price_snapshot_survives_tariff_change(): void
    {
        $order = $this->createOrder($this->ownCustomer, 1);
        $product = \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.prices.store'), [
                'product_id' => $product->id,
                'plan_id'    => 1,
                'amount'     => '90000000', // افزایش تعرفه
            ])
            ->assertRedirect();

        $item = $order->items->first();
        $this->assertEquals(400_000_000, $item->fresh()->unit_price); // تغییر نکرده
        $this->assertEquals(400_000_000, $order->fresh()->final_amount);

        // تعرفه جدید واقعاً فعال شده
        $this->assertEquals(900_000_000, $product->currentPrice(1)->amount);
    }

    public function test_added_item_uses_current_active_tariff(): void
    {
        $order = $this->createOrder($this->ownCustomer);
        $product = \App\Models\Product::where('slug', 'wordpress-shop')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.orders.items.store', $order), [
                'product_id' => $product->id,
                'plan_id'    => 2, // حرفه‌ای — ۶۰۰ میلیون ریال
                'quantity'   => 1,
            ])
            ->assertRedirect();

        $this->assertEquals(1_000_000_000, $order->fresh()->total_amount);   // 400 + 600
        $this->assertEquals(1_000_000_000, $order->fresh()->final_amount);
    }

    /* ---------------- ماشین وضعیت ---------------- */

    public function test_invalid_status_transition_is_rejected(): void
    {
        $order = $this->createOrder($this->ownCustomer);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.status', $order), ['status' => 'in_project'])
            ->assertSessionHasErrors('status');

        $this->assertEquals(OrderStatus::UnderReview, $order->fresh()->status);
    }

    public function test_lost_status_requires_reason(): void
    {
        $order = $this->createOrder($this->ownCustomer);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.status', $order), ['status' => 'lost'])
            ->assertSessionHasErrors('reason');

        $this->post(route('admin.orders.status', $order), ['status' => 'lost', 'reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertEquals(OrderStatus::UnderReview, $order->fresh()->status);
    }

    public function test_valid_transition_is_recorded_in_history_and_audit(): void
    {
        $order = $this->createOrder($this->ownCustomer);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.status', $order), ['status' => 'price_approved'])
            ->assertRedirect();

        $this->assertEquals(OrderStatus::PriceApproved, $order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => 'under_review',
            'to_status' => 'price_approved',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.status_changed']);
    }

    /* ---------------- تخفیف ---------------- */

    public function test_discount_is_applied_and_audited(): void
    {
        $order = $this->createOrder($this->ownCustomer);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.discount', $order), ['discount_amount' => '2000000'])
            ->assertRedirect();

        $this->assertEquals(400_000_000, $order->fresh()->total_amount);
        $this->assertEquals(20_000_000, $order->fresh()->discount_amount); // ۲ میلیون تومان = ۲۰ میلیون ریال
        $this->assertEquals(380_000_000, $order->fresh()->final_amount);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.discount_applied']);

        // تخفیف بیشتر از کل — رد شود
        $this->post(route('admin.orders.discount', $order), ['discount_amount' => '999999999'])
            ->assertSessionHasErrors('discount_amount');
    }

    /* ---------------- دسترسی افقی ---------------- */

    public function test_other_agent_cannot_view_order_of_foreign_customer(): void
    {
        $order = $this->createOrder($this->ownCustomer);

        $this->actingAs($this->otherAgent)
            ->get(route('admin.orders.show', $order))
            ->assertForbidden();
    }

    public function test_owner_agent_can_view_own_order(): void
    {
        $order = $this->createOrder($this->ownCustomer);

        $this->actingAs($this->agent)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->code);
    }

    public function test_manager_with_view_all_can_view_all_orders(): void
    {
        $order = $this->createOrder($this->otherCustomer);

        $this->actingAs($this->manager)
            ->get(route('admin.orders.show', $order))
            ->assertOk();
    }

    public function test_agent_order_index_is_scoped_to_own_customers(): void
    {
        $own = $this->createOrder($this->ownCustomer);
        $foreign = $this->createOrder($this->otherCustomer);

        $response = $this->actingAs($this->agent)->get(route('admin.orders.index'));
        $response->assertOk()
            ->assertSee($own->code)
            ->assertDontSee($foreign->code);
    }
}
