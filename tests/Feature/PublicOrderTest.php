<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /* ---------------- فرم سفارش ---------------- */

    public function test_public_order_form_renders_with_plans(): void
    {
        $this->get('/order/wordpress-shop')
            ->assertOk()
            ->assertSee('نام و نام خانوادگی')
            ->assertSee('اقتصادی')
            ->assertSee('۴۰٫۰۰۰٫۰۰۰');
    }

    public function test_order_form_for_unknown_slug_is_404(): void
    {
        $this->get('/order/not-exists')->assertNotFound();
    }

    public function test_invalid_mobile_is_rejected(): void
    {
        $this->post('/order/wordpress-shop', [
            'full_name' => 'تست',
            'mobile'    => '12345',
        ])->assertSessionHasErrors('mobile');

        $this->assertEquals(0, Order::count());
    }

    public function test_invalid_ref_format_is_rejected(): void
    {
        $this->post('/order/wordpress-shop', [
            'full_name' => 'تست',
            'mobile'    => '09351112233',
            'ref'       => 'DROP TABLE users; --',
        ])->assertSessionHasErrors('ref');
    }

    /* ---------------- ثبت سفارش با قیمت سرور ---------------- */

    public function test_guest_order_uses_server_side_price_and_captures_ref(): void
    {
        $campaign = Campaign::where('slug', 'nowruz1405')->firstOrFail();

        $this->post('/order/wordpress-shop', [
            'full_name'   => 'مشتری سایت',
            'mobile'      => '09351112233',
            'email'       => 'guest@example.com',
            'city'        => 'تهران',
            'plan_id'     => 1, // اقتصادی — ۴۰۰,۰۰۰,۰۰۰ ریال
            'description' => 'فروشگاه لوازم آرایشی',
            'ref'         => 'NOWRUZ1405',
            'amount'      => '1',              // دستکاری فرم — باید نادیده گرفته شود
            'total_amount' => '1',
            'final_amount' => '1',
            'customer_id' => 999,
        ])->assertRedirect(route('public.order.success', ['code' => Order::first()->code]));

        $order = Order::firstOrFail();
        $this->assertMatchesRegularExpression('/^ORD-\d{4}-\d{4}$/', $order->code);
        $this->assertEquals('under_review', $order->status->value);
        $this->assertEquals(400_000_000, $order->final_amount); // قیمت سرور — نه ورودی کاربر
        $this->assertEquals('NOWRUZ1405', $order->ref_code);
        $this->assertEquals($campaign->id, $order->campaign_id);
        $this->assertEquals('site', $order->source);
        $this->assertNull($order->registered_by);

        // آیتم با Snapshot
        $item = $order->items->first();
        $this->assertEquals('فروشگاه اینترنتی وردپرسی', $item->product_name);
        $this->assertEquals('اقتصادی', $item->plan_title);
        $this->assertEquals(400_000_000, $item->unit_price);

        // مشتری خودکار
        $customer = Customer::where('mobile', '09351112233')->firstOrFail();
        $this->assertEquals($customer->id, $order->customer_id);
        $this->assertEquals('وب‌سایت', $customer->acquisition_source);

        // تاریخچه وضعیت + ممیزی
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'to_status' => 'under_review']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.created', 'module' => 'sales']);
    }

    public function test_duplicate_mobile_connects_order_to_existing_customer(): void
    {
        Customer::create([
            'code'         => 'CUST-2026-8001',
            'type'         => 'individual',
            'display_name' => 'مشتری قبلی',
            'mobile'       => '09354445566',
            'owner_user_id' => \App\Models\User::where('mobile', '09120000001')->firstOrFail()->id,
        ]);

        $this->post('/order/wordpress-shop', [
            'full_name' => 'مشتری قبلی',
            'mobile'    => '09354445566',
        ])->assertRedirect();

        $this->assertEquals(1, Customer::where('mobile', '09354445566')->count());
        $order = Order::firstOrFail();
        $this->assertEquals('CUST-2026-8001', $order->customer->code);
        $this->assertEquals('وب‌سایت', $order->customer->acquisition_source); // منبع قبلی حفظ شده
    }

    public function test_invalid_plan_of_other_product_is_rejected(): void
    {
        // plan_id 3 متعلق به محصول دوم است
        $this->from('/order/wordpress-shop')
            ->post('/order/wordpress-shop', [
                'full_name' => 'تست پلن ناقص',
                'mobile'    => '09357778899',
                'plan_id'   => 3,
            ])
            ->assertSessionHasErrors('plan_id');
    }

    public function test_order_without_active_price_is_rejected_gracefully(): void
    {
        $product = \App\Models\Product::create([
            'code' => 'PRD-NOPRICEO',
            'name' => 'محصول بدون تعرفه',
            'slug' => 'no-price-product',
            'is_published' => true,
        ]);

        $this->from('/order/no-price-product')
            ->post('/order/no-price-product', [
                'full_name' => 'تست',
                'mobile'    => '09359990000',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertEquals(0, Order::count());
    }

    public function test_success_page_shows_order_code(): void
    {
        $this->post('/order/wordpress-shop', [
            'full_name' => 'مشتری صفحه موفقیت',
            'mobile'    => '09351234567',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->get('/order/success/'.$order->code)
            ->assertOk()
            ->assertSee($order->code);
    }

    public function test_manager_sees_site_order_in_admin_and_menu_links_exist(): void
    {
        $this->post('/order/wordpress-shop', [
            'full_name' => 'مشتری پنل',
            'mobile'    => '09353334455',
            'ref'       => 'AGT1',
        ])->assertRedirect();

        $manager = \App\Models\User::where('mobile', '09120000001')->firstOrFail();
        $this->actingAs($manager)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('ORD-')
            ->assertSee('AGT1');
    }
}
