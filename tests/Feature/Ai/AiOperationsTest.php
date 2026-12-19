<?php

namespace Tests\Feature\Ai;

use App\AI\Services\AiSettings;
use App\AI\Providers\OpenAiProvider;
use App\Models\Ai\AiApprovalRequest;
use App\Models\Ai\AiChatbotSession;
use App\Models\Ai\AiConversation;
use App\Models\Ai\AiModel;
use App\Models\Ai\AiProvider;
use App\Models\Ai\AiToolExecution;
use App\Models\Ai\AiUsageLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * سناریوهای عملیاتی: حلقه ابزار دستیار مدیریتی + تأیید، تیکت از چت‌بات، سقف روزانه IP،
 * هشدار تغییر آدرس MCP و پاک‌سازی دوره‌ای. فراخوانی OpenAI با Http::fake (کد واقعی درایور اجرا می‌شود).
 */
class AiOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    /** @var list<array> */
    protected array $sent = [];

    /** @var list<array> پاسخ‌های صف‌شده برای /chat/completions */
    protected array $queue = [];

    /** پاسخ خطای Provider (برای آزمون خطا) */
    protected ?array $failWith = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();

        $provider = AiProvider::create(['name' => 'OpenAI', 'driver' => 'openai', 'api_key' => 'sk-test-'.str_repeat('y', 30), 'is_active' => true, 'is_default' => true, 'settings' => ['default_model' => 'gpt-test']]);
        AiModel::create(['provider_id' => $provider->id, 'model_id' => 'gpt-test', 'is_active' => true]);

        Http::fake(function (HttpRequest $request) {
            $this->sent[] = ['url' => $request->url(), 'body' => $request->data()];
            if ($this->failWith) {
                return Http::response($this->failWith, 401);
            }
            $message = array_shift($this->queue) ?? ['role' => 'assistant', 'content' => 'پاسخ پیش‌فرض.'];

            return Http::response(['model' => 'gpt-test', 'choices' => [['message' => $message, 'finish_reason' => 'stop']], 'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 20, 'total_tokens' => 120]]);
        });
    }

    protected function toolCall(string $id, string $name, array $args): array
    {
        return ['role' => 'assistant', 'content' => null, 'tool_calls' => [['id' => $id, 'type' => 'function', 'function' => ['name' => $name, 'arguments' => json_encode($args)]]]];
    }

    public function test_gpt_6_luna_disables_reasoning_for_chat_completions_tool_calls(): void
    {
        $provider = AiProvider::firstOrFail();
        $driver = new OpenAiProvider($provider);

        $driver->chat('gpt-6-luna', [['role' => 'user', 'content' => 'سلام']], [
            ['name' => 'get_info', 'description' => 'اطلاعات', 'parameters' => ['type' => 'object', 'properties' => []]],
        ]);

        $this->assertSame('none', $this->sent[0]['body']['reasoning_effort']);
    }

    public function test_assistant_runs_read_tool_then_sensitive_tool_only_creates_approval(): void
    {
        $product = Product::firstOrFail();
        $plan = $product->activePlans()->first();
        $before = (int) $product->currentPrice($plan->id)->amount;

        $this->queue = [
            $this->toolCall('call_1', 'get_statistics', ['topic' => 'products']),
            $this->toolCall('call_2', 'update_pricing', ['product_id' => $product->id, 'plan_id' => $plan->id, 'amount_toman' => 9_900_000, 'note' => 'از دستیار']),
            ['role' => 'assistant', 'content' => 'درخواست تغییر قیمت ثبت شد و در انتظار تأیید است.'],
        ];

        $r = $this->actingAs($this->admin)->postJson(route('admin.ai.assistant.message'), ['message' => 'قیمت را ۹٫۹ میلیون کن'])->assertOk()->json();

        $this->assertSame('درخواست تغییر قیمت ثبت شد و در انتظار تأیید است.', $r['reply']);
        $this->assertSame(['get_statistics', 'update_pricing'], array_column($r['tools'], 'name'));
        $this->assertSame('success', $r['tools'][0]['status']);
        $this->assertSame('pending_approval', $r['tools'][1]['status']);
        $this->assertMatchesRegularExpression('/^APR-[A-Z0-9]{8}$/', $r['tools'][1]['approval']);

        // قیمت تغییر نکرده — فقط درخواست تأیید
        $this->assertSame($before, (int) $product->fresh()->currentPrice($plan->id)->amount);
        $approval = AiApprovalRequest::where('code', $r['tools'][1]['approval'])->firstOrFail();
        $this->assertSame('pending', $approval->status);

        // درخواست دوم مدل: نتیجه ابزار با tool_call_id درست برگشت؛ ابزارها برای مدل ارسال شدند
        $chat = collect($this->sent)->filter(fn ($s) => str_ends_with($s['url'], '/chat/completions'))->values();
        $this->assertCount(3, $chat);
        $this->assertNotEmpty($chat[0]['body']['tools']);
        $toolMsg = collect($chat[1]['body']['messages'])->firstWhere('role', 'tool');
        $this->assertSame('call_1', $toolMsg['tool_call_id']);

        // ثبت مکالمه، اجرای ابزار و مصرف
        $conv = AiConversation::findOrFail($r['conversation_id']);
        $this->assertSame($this->admin->id, $conv->user_id);
        $this->assertSame(2, $conv->messages()->where('role', 'tool')->count());
        $this->assertSame(2, AiToolExecution::where('channel', 'assistant')->count());
        $this->assertSame(3, AiUsageLog::where('purpose', 'assistant')->count());

        // بدون تیک تأیید اجرا نمی‌شود؛ با تأیید صریح اجرا می‌شود (قیمت جدید = ریال)
        $this->post(route('admin.ai.approvals.approve', $approval), [])->assertSessionHasErrors('confirm');
        $this->assertSame('pending', $approval->fresh()->status);
        $this->post(route('admin.ai.approvals.approve', $approval), ['confirm' => 1])->assertRedirect();
        $this->assertSame('executed', $approval->fresh()->status);
        $this->assertSame(99_000_000, (int) $product->fresh()->currentPrice($plan->id)->amount);
    }

    public function test_assistant_conversations_are_private_per_user(): void
    {
        $this->queue = [['role' => 'assistant', 'content' => 'سلام']];
        $r = $this->actingAs($this->admin)->postJson(route('admin.ai.assistant.message'), ['message' => 'سلام'])->assertOk()->json();

        $role = Role::create(['name' => 'asst', 'title' => 'دستیار']);
        $role->permissions()->sync(\App\Models\Permission::whereIn('name', ['ai.assistant.access', 'dashboard.view'])->pluck('id'));
        $other = User::create(['fullname' => 'کاربر دیگر', 'mobile' => '09351119988', 'password' => 'Passw0rd123', 'status' => 'active']);
        $other->roles()->sync([$role->id]);

        $this->actingAs($other)->postJson(route('admin.ai.assistant.message'), ['message' => 'ادامه', 'conversation_id' => $r['conversation_id']])->assertNotFound();
        $this->actingAs($other)->get(route('admin.ai.assistant.index', ['c' => $r['conversation_id']]))->assertNotFound();
    }

    public function test_assistant_provider_error_shows_trace_id_not_details(): void
    {
        $this->failWith = ['error' => ['message' => 'Incorrect API key provided: sk-test-yyyy', 'code' => 'invalid_api_key']];
        $r = $this->actingAs($this->admin)->postJson(route('admin.ai.assistant.message'), ['message' => 'سلام'])->assertOk()->json();

        $this->assertNotEmpty($r['error']);
        $this->assertMatchesRegularExpression('/^AI-[A-Z0-9]{10}$/', $r['trace_id']);
        $this->assertStringNotContainsString('sk-test', json_encode($r));
        $this->assertStringNotContainsString('Incorrect API key', json_encode($r));
    }

    public function test_logged_in_customer_support_request_creates_real_ticket(): void
    {
        app(AiSettings::class)->set(['chatbot.enabled' => true]);
        $user = User::where('mobile', '09120000010')->firstOrFail();
        $customer = Customer::create(['code' => 'CUST-1405-0777', 'type' => 'individual', 'display_name' => 'مشتری چت‌بات', 'mobile' => '09351110777', 'status' => 'active', 'owner_user_id' => 1]);
        $customer->forceFill(['user_id' => $user->id])->save(); // همان روش SupportPortalTest (user_id قابل mass-assign نیست)

        $r = $this->actingAs($user)->postJson(route('ai.chatbot.lead'), [
            'kind' => 'support', 'full_name' => 'مشتری چت‌بات', 'mobile' => '09351110777', 'need_type' => 'سایت باز نمی‌شود', 'consent' => 1,
        ])->assertOk()->json();

        $this->assertSame('ticket', $r['type']);
        $ticket = Ticket::where('code', $r['code'])->firstOrFail();
        $this->assertSame($customer->id, $ticket->customer_id);
        $this->assertStringContainsString('سایت باز نمی‌شود', $ticket->subject);
        $session = AiChatbotSession::firstOrFail();
        $this->assertSame($ticket->id, $session->ticket_id);
        $this->assertSame('handed_off', $session->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ai.chatbot.ticket_created']);
    }

    public function test_daily_ip_cap_returns_429_without_calling_provider(): void
    {
        app(AiSettings::class)->set(['chatbot.enabled' => true, 'chatbot.daily_ip_limit' => 2]);
        $this->postJson(route('ai.chatbot.message'), ['message' => 'سؤال یک'])->assertOk();
        $this->postJson(route('ai.chatbot.message'), ['message' => 'سؤال دو'])->assertOk();
        $this->sent = [];
        $this->postJson(route('ai.chatbot.message'), ['message' => 'سؤال سه'])->assertStatus(429);
        $this->assertSame([], $this->sent);
    }

    public function test_panel_warns_when_mcp_url_changes_and_acknowledge_resets(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.ai.connections.ack-url'))->assertRedirect();
        $known = app(AiSettings::class)->get('mcp.last_known_url');
        $this->assertSame(route('ai.mcp'), $known);
        $this->get(route('admin.ai.connections.index'))->assertOk()->assertDontSee('تغییر کرده است');

        // جابه‌جایی نصب به دامنه/مسیر جدید (بدون تغییر کد) — درخواست واقعی با Host و SCRIPT_NAME جدید
        $root = 'https://new-domain.example/apps/idehban';
        $srv = ['HTTP_HOST' => 'new-domain.example', 'HTTPS' => 'on', 'SERVER_PORT' => 443,
            'SCRIPT_NAME' => '/apps/idehban/index.php', 'SCRIPT_FILENAME' => public_path('index.php'), 'PHP_SELF' => '/apps/idehban/index.php'];
        $this->call('GET', $root.'/admin/ai/connections', [], [], [], $srv)->assertOk()
            ->assertSee('تغییر کرده است')->assertSee($known, false)->assertSee($root.'/mcp', false);
        $this->call('GET', $root.'/admin/ai', [], [], [], $srv)->assertOk()->assertSee('آدرس MCP تغییر کرده است');

        $this->call('POST', $root.'/admin/ai/connections-check/url', ['_token' => csrf_token()], [], [], $srv)->assertRedirect();
        $this->assertSame($root.'/mcp', tap(app(AiSettings::class))->flush()->get('mcp.last_known_url'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'ai.mcp_url.acknowledged']);
    }

    public function test_prune_respects_retention_and_dry_run(): void
    {
        $old = AiUsageLog::create(['purpose' => 'chatbot', 'status' => 'success', 'input_tokens' => 1, 'output_tokens' => 1]);
        $old->forceFill(['created_at' => now()->subDays(800)])->save();
        $fresh = AiUsageLog::create(['purpose' => 'chatbot', 'status' => 'success', 'input_tokens' => 1, 'output_tokens' => 1]);

        $this->artisan('ai:prune', ['--dry-run' => true])->expectsOutputToContain('usage_logs')->assertSuccessful();
        $this->assertSame(2, AiUsageLog::count());

        $this->artisan('ai:prune')->assertSuccessful();
        $this->assertSame([$fresh->id], AiUsageLog::pluck('id')->all());
    }
}
