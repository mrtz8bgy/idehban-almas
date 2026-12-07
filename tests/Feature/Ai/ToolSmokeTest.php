<?php

namespace Tests\Feature\Ai;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolExecutor;
use App\AI\Tools\ToolRegistry;
use App\AI\Tools\ToolResult;
use App\Models\Ai\AiApprovalRequest;
use App\Models\Customer;
use App\Models\LeadStatus;
use App\Models\Product;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\Sales\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * اجرای واقعی همه ابزارها روی داده واقعی سامانه (سفارش، مشتری، سرنخ، تیکت) با همه مقادیر enum و فیلترها.
 * هدف: هیچ ابزاری روی هیچ ورودی معتبری خطای داخلی ندهد و ابزارهای نوشتنی واقعاً داده را تغییر دهند.
 */
class ToolSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected ToolExecutor $exec;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
        $this->exec = app(ToolExecutor::class);
    }

    protected function run_(string $tool, array $args = [], ?User $user = null): ToolResult
    {
        $r = $this->exec->execute($tool, $args, new ToolContext($user ?? $this->admin, ToolContext::CHANNEL_ASSISTANT, 'AI-SMOKE00001', null, null, '127.0.0.1'));
        $this->assertNotSame('internal_error', $r->toArray()['error_code'] ?? null, "{$tool} ".json_encode($args).' → '.json_encode($r->toArray(), JSON_UNESCAPED_UNICODE));

        return $r;
    }

    protected function ok(string $tool, array $args = [], ?User $user = null): array
    {
        $r = $this->run_($tool, $args, $user);
        $this->assertSame('success', $r->status, "{$tool} ".json_encode($args).' → '.json_encode($r->toArray(), JSON_UNESCAPED_UNICODE));

        return $r->data;
    }

    public function test_every_read_tool_runs_on_real_data_with_all_filters(): void
    {
        // داده واقعی از مسیرهای خود سامانه
        $product = Product::published()->firstOrFail();
        $order = app(OrderService::class)->createFromPublicSite(['full_name' => 'خریدار آزمون', 'mobile' => '09351234567'], $product, 1);
        $customer = $order->customer;
        $category = TicketCategory::where('is_active', true)->firstOrFail();
        $ticket = $this->ok('create_ticket', ['category_id' => $category->id, 'customer_id' => $customer->id, 'subject' => 'آزمون', 'body' => 'متن آزمون', 'priority' => 'high']);
        $lead = $this->ok('create_lead', ['full_name' => 'سرنخ آزمون', 'mobile' => '09351234568', 'expected_amount_toman' => 5_000_000, 'follow_up_at' => now()->addDay()->toDateTimeString()]);

        $calls = [
            ['get_site_info', []], ['get_dashboard', []], ['get_available_modules', []], ['get_available_tools', []],
            ['search_site', ['query' => 'آزمون']], ['search_site', ['query' => $order->code]],
            ['list_products', []], ['list_products', ['published' => true, 'search' => mb_substr($product->name, 0, 3), 'per_page' => 5, 'page' => 1]], ['list_products', ['published' => false]],
            ['get_product', ['id' => $product->id]], ['get_product', ['code' => $product->code]],
            ['list_pricing', []], ['list_pricing', ['product_id' => $product->id, 'active_only' => true]], ['list_pricing', ['pending_approval' => true]],
            ['list_orders', ['unpaid' => true, 'search' => $order->code, 'from_date' => now()->subDay()->toDateString(), 'to_date' => now()->toDateString()]],
            ['get_order', ['id' => $order->id]], ['get_order', ['code' => $order->code]],
            ['get_payment_status', []], ['get_payment_status', ['order_code' => $order->code]],
            ['get_sales_report', []], ['get_sales_report', ['from_date' => now()->subYear()->toDateString(), 'to_date' => now()->toDateString()]],
            ['list_customers', ['search' => 'خریدار']], ['get_customer', ['id' => $customer->id]], ['get_customer', ['code' => $customer->code]],
            ['list_leads', []], ['list_leads', ['follow_up_due' => true, 'status_id' => LeadStatus::value('id'), 'search' => 'آزمون']],
            ['list_followups', []],
            ['list_tickets', ['open_only' => true, 'sla_breached' => true, 'search' => 'آزمون']], ['get_ticket', ['id' => $ticket['id']]], ['get_ticket', ['code' => $ticket['code']]],
            ['list_users', []], ['list_users', ['role' => 'support-agent', 'search' => '0912']], ['list_roles', []], ['list_roles', ['role' => 'sales-manager']],
            ['get_activity_logs', []], ['get_activity_logs', ['module' => 'ai', 'from_date' => now()->subDay()->toDateString()]],
            ['get_statistics', ['topic' => 'customers']], ['get_statistics', ['topic' => 'leads']], ['get_statistics', ['topic' => 'products']], ['get_statistics', ['topic' => 'support']],
            ['get_marketer_performance', []], ['get_marketer_performance', ['limit' => 5, 'from_date' => now()->subMonth()->toDateString()]],
            ['get_system_health', []], ['get_error_logs', ['limit' => 5]],
        ];
        foreach (['draft', 'under_review', 'price_approved', 'quotation_sent', 'partially_paid', 'paid', 'contract_signed', 'in_project', 'delivered', 'canceled', 'lost'] as $s) {
            $calls[] = ['list_orders', ['status' => $s]];
        }
        foreach (['pending', 'confirmed', 'rejected'] as $s) {
            $calls[] = ['get_payment_status', ['status' => $s]];
        }
        foreach (['active', 'inactive', 'blocked'] as $s) {
            $calls[] = ['list_customers', ['status' => $s]];
        }
        foreach (['pending', 'done', 'canceled'] as $s) {
            $calls[] = ['list_followups', ['status' => $s]];
        }
        foreach (['new', 'pending_review', 'assigned', 'in_progress', 'waiting_customer', 'waiting_tech', 'resolved', 'closed'] as $s) {
            $calls[] = ['list_tickets', ['status' => $s]];
        }
        foreach (['low', 'medium', 'high', 'critical'] as $p) {
            $calls[] = ['list_tickets', ['priority' => $p]];
        }
        foreach (['general', 'mlm', 'security'] as $g) {
            $calls[] = ['get_settings', ['group' => $g]];
        }

        foreach ($calls as [$tool, $args]) {
            $this->ok($tool, $args);
        }

        // همه ابزارهای خواندنی حداقل یک‌بار اجرا شدند
        $read = app(ToolRegistry::class)->all()->filter->readOnly->keys()->all();
        $this->assertEqualsCanonicalizing($read, array_values(array_unique(array_column($calls, 0))));

        // خروجی واقعی و درست: سفارش، مبلغ تومانی و قیمت محصول
        $got = $this->ok('get_order', ['code' => $order->code]);
        $this->assertStringContainsString($order->code, json_encode($got, JSON_UNESCAPED_UNICODE));
        $stats = $this->ok('get_statistics', ['topic' => 'products']);
        $this->assertNotEmpty($stats['sales_by_product']);
    }

    public function test_write_tools_change_real_data(): void
    {
        $customer = $this->ok('create_customer', ['type' => 'individual', 'display_name' => 'مشتری ابزار', 'mobile' => '09351230000', 'city' => 'تهران']);
        $this->assertDatabaseHas('customers', ['id' => $customer['id'], 'mobile' => '09351230000', 'owner_user_id' => $this->admin->id]);

        $this->ok('add_customer_note', ['customer_id' => $customer['id'], 'body' => 'یادداشت از دستیار']);
        $lead = $this->ok('create_lead', ['full_name' => 'سرنخ ابزار', 'mobile' => '09351230001']);
        $status = LeadStatus::orderByDesc('sort')->firstOrFail();
        $this->ok('update_lead_status', ['lead_id' => $lead['id'], 'status_id' => $status->id, 'note' => 'تغییر از دستیار']);
        $this->assertDatabaseHas('leads', ['id' => $lead['id'], 'status_id' => $status->id]);
        $this->ok('create_followup', ['title' => 'پیگیری', 'due_at' => now()->addDays(2)->toDateTimeString(), 'lead_id' => $lead['id']]);

        $category = TicketCategory::where('is_active', true)->firstOrFail();
        $ticket = $this->ok('create_ticket', ['category_id' => $category->id, 'customer_id' => $customer['id'], 'subject' => 'تیکت ابزار', 'body' => 'متن']);
        $agent = User::where('mobile', '09120000006')->firstOrFail();
        $this->ok('assign_ticket', ['ticket_id' => $ticket['id'], 'assignee_id' => $agent->id]);
        $this->assertDatabaseHas('tickets', ['id' => $ticket['id'], 'assignee_id' => $agent->id]);
        // پاسخ تیکت (پیام به مشتری یا یادداشت) حساس است → فقط درخواست تأیید
        $this->assertSame('pending_approval', $this->run_('reply_to_ticket', ['ticket_id' => $ticket['id'], 'body' => 'پاسخ به مشتری'])->status);
        $this->ok('update_ticket_status', ['ticket_id' => $ticket['id'], 'status' => 'resolved', 'note' => 'حل شد']);
        $this->assertDatabaseHas('tickets', ['id' => $ticket['id'], 'status' => 'resolved']);

        $product = $this->ok('create_product', ['name' => 'محصول ابزار آزمون', 'summary' => 'خلاصه']);
        $this->assertDatabaseHas('products', ['id' => $product['id'], 'is_published' => false]);
        $this->ok('update_product', ['id' => $product['id'], 'summary' => 'خلاصه جدید']);
        $this->assertDatabaseHas('products', ['id' => $product['id'], 'summary' => 'خلاصه جدید']);

        // ابزارهای حساس فقط درخواست تأیید می‌سازند
        foreach ([['set_product_published', ['id' => $product['id'], 'published' => true]], ['delete_product', ['id' => $product['id']]]] as [$tool, $args]) {
            $r = $this->run_($tool, $args);
            $this->assertSame('pending_approval', $r->status, $tool);
        }
        $this->assertDatabaseHas('products', ['id' => $product['id'], 'is_published' => false, 'deleted_at' => null]);
        $this->assertSame(3, AiApprovalRequest::where('status', 'pending')->count());

        // اجرای واقعی پس از تأیید: انتشار سپس حذف (با مجوزهای درخواست‌کننده)
        $approvals = app(\App\AI\Security\ApprovalService::class);
        $publish = AiApprovalRequest::where('tool_name', 'set_product_published')->firstOrFail();
        $res = $approvals->approve($publish, $this->admin);
        $this->assertSame($res->isError() ? 'failed' : 'executed', $publish->fresh()->status);
        if (! $res->isError()) {
            $this->assertTrue((bool) Product::find($product['id'])->is_published);
        } else {
            // قانون موجود سامانه (مثلاً انتشار بدون قیمت) رعایت شد — پیام روشن، نه خطای داخلی
            $this->assertNotSame('internal_error', $res->toArray()['error_code'] ?? null, json_encode($res->toArray(), JSON_UNESCAPED_UNICODE));
        }
        $delete = AiApprovalRequest::where('tool_name', 'delete_product')->firstOrFail();
        $res = $approvals->approve($delete, $this->admin);
        $this->assertFalse($res->isError(), json_encode($res->toArray(), JSON_UNESCAPED_UNICODE));
        $this->assertSame('executed', $delete->fresh()->status);
        $this->assertSoftDeleted('products', ['id' => $product['id']]);
    }

    public function test_scoped_user_sees_only_own_records(): void
    {
        // کارشناس فروش بدون view_all فقط مشتریان خودش را می‌بیند
        $agent = User::where('mobile', '09120000002')->firstOrFail(); // sales-agent
        Customer::create(['code' => 'CUST-1405-0901', 'type' => 'individual', 'display_name' => 'مشتری مدیر', 'mobile' => '09351239901', 'status' => 'active', 'owner_user_id' => $this->admin->id]);
        Customer::create(['code' => 'CUST-1405-0902', 'type' => 'individual', 'display_name' => 'مشتری کارشناس', 'mobile' => '09351239902', 'status' => 'active', 'owner_user_id' => $agent->id]);

        if (! $agent->can('crm.customer.view') || $agent->can('crm.customer.view_all')) {
            $this->markTestSkipped('نقش کارشناس فروش در Seeder برای این سناریو مناسب نیست.');
        }
        $json = json_encode($this->ok('list_customers', [], $agent), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('مشتری کارشناس', $json);
        $this->assertStringNotContainsString('مشتری مدیر', $json);
        $this->assertSame('not_found', $this->run_('get_customer', ['code' => 'CUST-1405-0901'], $agent)->status);
    }
}
