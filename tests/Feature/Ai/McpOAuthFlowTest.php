<?php

namespace Tests\Feature\Ai;

use App\Models\Ai\AiApprovalRequest;
use App\Models\Ai\AiConnection;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * سناریوی کامل اتصال ChatGPT: Discovery → DCR → تأیید مدیر → Authorize (PKCE) → Token → tools/list → tools/call
 * + خطاها (PKCE نادرست، Replay کد، Refresh Reuse، ابطال، توکن در Query) + جریان تأیید عملیات حساس.
 */
class McpOAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected const REDIRECT = 'https://chatgpt.com/connector_platform_oauth_redirect';

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
    }

    protected function pkce(): array
    {
        $verifier = Str::random(64);

        return [$verifier, rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=')];
    }

    protected function mcp(?string $token, string $method, array $params = [], int $id = 1, array $headers = []): TestResponse
    {
        $h = array_merge(['Accept' => 'application/json, text/event-stream', 'MCP-Protocol-Version' => '2025-06-18'], $headers);
        if ($token) {
            $h['Authorization'] = 'Bearer '.$token;
        }

        // هدرها فقط برای همین درخواست (withHeaders روی درخواست‌های بعدی هم می‌ماند)
        return $this->postJson(route('ai.mcp'), ['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => (object) $params], $h);
    }

    /** DCR + فعال‌سازی + Authorize + Token — خروجی: [connection, tokens] */
    protected function connect(string $access = 'read', ?User $user = null): array
    {
        $user ??= $this->admin;
        $reg = $this->postJson(route('ai.oauth.register'), ['client_name' => 'ChatGPT', 'redirect_uris' => [self::REDIRECT], 'token_endpoint_auth_method' => 'none'])
            ->assertCreated()->json();
        $connection = AiConnection::where('client_id', $reg['client_id'])->firstOrFail();
        $connection->update(['status' => 'active', 'access_level' => $access]);

        [$verifier, $challenge] = $this->pkce();
        $params = ['response_type' => 'code', 'client_id' => $reg['client_id'], 'redirect_uri' => self::REDIRECT, 'code_challenge' => $challenge,
            'code_challenge_method' => 'S256', 'state' => 'xyz', 'scope' => 'mcp offline_access', 'resource' => route('ai.mcp')];

        $this->actingAs($user)->get(route('ai.oauth.authorize', $params))->assertOk()->assertSee('اجازه می‌دهم');
        $res = $this->actingAs($user)->post(route('ai.oauth.approve'), $params + ['decision' => 'approve'])->assertRedirect();
        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertSame('xyz', $q['state']);
        $this->assertSame(url('/'), $q['iss']);

        $tokens = $this->postJson(route('ai.oauth.token'), ['grant_type' => 'authorization_code', 'client_id' => $reg['client_id'], 'code' => $q['code'],
            'redirect_uri' => self::REDIRECT, 'code_verifier' => $verifier, 'resource' => route('ai.mcp')])->assertOk()->json();
        $this->app['auth']->forgetGuards();

        return [$connection->fresh(), $tokens + ['_code' => $q['code'], '_verifier' => $verifier, '_client' => $reg['client_id']]];
    }

    public function test_discovery_metadata_and_401_challenge(): void
    {
        $pr = $this->getJson(route('ai.oauth.protected-resource'))->assertOk()->json();
        $this->assertSame(route('ai.mcp'), $pr['resource']);
        $this->assertContains(url('/'), $pr['authorization_servers']);

        $as = $this->getJson(route('ai.oauth.metadata'))->assertOk()->json();
        $this->assertSame(url('/'), $as['issuer']);
        $this->assertSame(route('ai.oauth.token'), $as['token_endpoint']);
        $this->assertSame(['S256'], $as['code_challenge_methods_supported']);
        $this->assertSame(route('ai.oauth.register'), $as['registration_endpoint']);

        $res = $this->mcp(null, 'tools/list')->assertUnauthorized();
        $this->assertStringContainsString('resource_metadata="'.route('ai.oauth.protected-resource').'"', $res->headers->get('WWW-Authenticate'));
    }

    public function test_full_flow_tools_list_and_call_with_read_only_connection(): void
    {
        [$connection, $tokens] = $this->connect('read');
        $this->assertStringStartsWith('iam_at_', $tokens['access_token']);
        $this->assertStringStartsWith('iam_rt_', $tokens['refresh_token']);
        $this->assertSame('Bearer', $tokens['token_type']);

        $init = $this->mcp($tokens['access_token'], 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1']])->assertOk()->json();
        $this->assertSame('Idehban Almas', $init['result']['serverInfo']['name']);

        $list = $this->mcp($tokens['access_token'], 'tools/list', [], 2)->assertOk()->json('result.tools');
        $names = collect($list)->pluck('name');
        $this->assertContains('get_statistics', $names);
        $this->assertNotContains('update_pricing', $names, 'اتصال فقط‌خواندنی نباید ابزار نوشتنی ببیند');
        $stat = collect($list)->firstWhere('name', 'get_statistics');
        $this->assertTrue($stat['annotations']['readOnlyHint']);

        $call = $this->mcp($tokens['access_token'], 'tools/call', ['name' => 'get_statistics', 'arguments' => ['topic' => 'customers']], 3, ['Mcp-Method' => 'tools/call', 'Mcp-Name' => 'get_statistics'])->assertOk()->json('result');
        $this->assertFalse($call['isError'] ?? false);
        $this->assertSame('success', $call['structuredContent']['status']);
        $this->assertDatabaseHas('ai_tool_executions', ['tool_name' => 'get_statistics', 'channel' => 'mcp', 'connection_id' => $connection->id, 'status' => 'success']);

        // ابزار نوشتنی روی اتصال فقط‌خواندنی قابل فراخوانی نیست
        $denied = $this->mcp($tokens['access_token'], 'tools/call', ['name' => 'update_pricing', 'arguments' => (object) []], 4)->json();
        $this->assertTrue(isset($denied['error']) || ($denied['result']['isError'] ?? false));

        // توکن در Query String پذیرفته نمی‌شود
        $this->postJson(route('ai.mcp').'?access_token='.$tokens['access_token'], ['jsonrpc' => '2.0', 'id' => 9, 'method' => 'tools/list'])->assertUnauthorized();
    }

    public function test_user_permissions_still_apply_through_mcp(): void
    {
        // کاربر دارای ai.mcp.access ولی بدون مجوز CRM → ابزار مشتریان را نمی‌بیند
        $role = Role::create(['name' => 'mcp_only', 'title' => 'فقط MCP']);
        $role->permissions()->sync(\App\Models\Permission::whereIn('name', ['ai.mcp.access', 'dashboard.view'])->pluck('id'));
        $user = User::create(['fullname' => 'کاربر محدود', 'mobile' => '09351112233', 'password' => 'Passw0rd123', 'status' => 'active']);
        $user->roles()->sync([$role->id]);

        [, $tokens] = $this->connect('read_write', $user);
        $names = collect($this->mcp($tokens['access_token'], 'tools/list')->json('result.tools'))->pluck('name');
        $this->assertNotContains('list_customers', $names);
        $this->assertNotContains('update_pricing', $names);

        $r = $this->mcp($tokens['access_token'], 'tools/call', ['name' => 'list_customers', 'arguments' => (object) []], 2)->json();
        $this->assertTrue(isset($r['error']) || ($r['result']['isError'] ?? false));
    }

    public function test_channel_permissions_are_separate_for_assistant_and_mcp(): void
    {
        // فقط دستیار پنل + مشاهده مشتری (بدون ai.mcp.access)
        $role = Role::create(['name' => 'assistant_only', 'title' => 'فقط دستیار']);
        $role->permissions()->sync(\App\Models\Permission::whereIn('name', ['ai.assistant.access', 'crm.customer.view', 'dashboard.view'])->pluck('id'));
        $user = User::create(['fullname' => 'کاربر دستیار', 'mobile' => '09351112255', 'password' => 'Passw0rd123', 'status' => 'active']);
        $user->roles()->sync([$role->id]);

        $names = app(\App\AI\Tools\ToolRegistry::class)->availableFor($user)->keys();
        $this->assertContains('list_customers', $names);   // دستیار: مجوزهای داده‌ای کافی است
        $this->assertContains('get_dashboard', $names);
        $this->assertNotContains('update_pricing', $names); // بدون مجوز محصول

        // MCP: مجوز ai.mcp.access را ندارد → حتی توکن معتبرِ قبلی هم پذیرفته نمی‌شود
        $role->permissions()->attach(\App\Models\Permission::where('name', 'ai.mcp.access')->value('id'));
        [, $tokens] = $this->connect('read_only', $user->fresh());
        $this->mcp($tokens['access_token'], 'tools/list')->assertOk();

        $role->permissions()->detach(\App\Models\Permission::where('name', 'ai.mcp.access')->value('id'));
        $res = $this->mcp($tokens['access_token'], 'tools/list', [], 3);
        $this->assertContains($res->status(), [401, 403]);
    }

    public function test_user_without_mcp_permission_cannot_authorize(): void
    {
        $role = Role::create(['name' => 'nomcp', 'title' => 'بدون MCP']);
        $user = User::create(['fullname' => 'بدون MCP', 'mobile' => '09351112244', 'password' => 'Passw0rd123', 'status' => 'active']);
        $user->roles()->sync([$role->id]);
        $reg = $this->postJson(route('ai.oauth.register'), ['redirect_uris' => [self::REDIRECT]])->json();
        AiConnection::where('client_id', $reg['client_id'])->update(['status' => 'active']);
        [, $challenge] = $this->pkce();

        $this->actingAs($user)->get(route('ai.oauth.authorize', ['response_type' => 'code', 'client_id' => $reg['client_id'], 'redirect_uri' => self::REDIRECT,
            'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'scope' => 'mcp']))->assertStatus(400)->assertDontSee('اجازه می‌دهم');
    }

    public function test_pending_dcr_connection_and_bad_redirect_are_rejected(): void
    {
        $reg = $this->postJson(route('ai.oauth.register'), ['redirect_uris' => [self::REDIRECT]])->assertCreated()->json();
        $this->assertSame('pending', AiConnection::where('client_id', $reg['client_id'])->value('status'));
        [, $challenge] = $this->pkce();
        $base = ['response_type' => 'code', 'client_id' => $reg['client_id'], 'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'scope' => 'mcp'];

        $this->actingAs($this->admin)->get(route('ai.oauth.authorize', $base + ['redirect_uri' => self::REDIRECT]))->assertStatus(400);

        AiConnection::where('client_id', $reg['client_id'])->update(['status' => 'active']);
        // redirect_uri ثبت‌نشده → صفحه خطا، نه ریدایرکت (جلوگیری از Open Redirect)
        $this->get(route('ai.oauth.authorize', $base + ['redirect_uri' => 'https://evil.example/cb']))->assertStatus(400);
        // بدون PKCE → خطا به redirect_uri معتبر
        $res = $this->get(route('ai.oauth.authorize', array_merge($base, ['redirect_uri' => self::REDIRECT, 'code_challenge_method' => 'plain'])));
        $res->assertRedirect();
        $this->assertStringContainsString('error=invalid_request', $res->headers->get('Location'));

        $this->postJson(route('ai.oauth.register'), ['redirect_uris' => ['http://evil.example/cb']])->assertStatus(400)->assertJson(['error' => 'invalid_redirect_uri']);
    }

    public function test_wrong_verifier_code_replay_and_refresh_reuse(): void
    {
        [$connection, $tokens] = $this->connect('read');

        // Replay کد → رد + ابطال توکن‌های صادرشده با آن کد
        $this->postJson(route('ai.oauth.token'), ['grant_type' => 'authorization_code', 'client_id' => $tokens['_client'], 'code' => $tokens['_code'],
            'redirect_uri' => self::REDIRECT, 'code_verifier' => $tokens['_verifier']])->assertStatus(400)->assertJson(['error' => 'invalid_grant']);
        $this->mcp($tokens['access_token'], 'tools/list')->assertUnauthorized();

        // اتصال تازه برای Refresh
        [, $t2] = $this->connect('read');
        $new = $this->postJson(route('ai.oauth.token'), ['grant_type' => 'refresh_token', 'client_id' => $t2['_client'], 'refresh_token' => $t2['refresh_token']])->assertOk()->json();
        $this->assertNotSame($t2['refresh_token'], $new['refresh_token']);
        $this->mcp($new['access_token'], 'tools/list')->assertOk();

        // استفاده مجدد از Refresh قدیمی → ابطال کل زنجیره
        $this->postJson(route('ai.oauth.token'), ['grant_type' => 'refresh_token', 'client_id' => $t2['_client'], 'refresh_token' => $t2['refresh_token']])->assertStatus(400);
        $this->mcp($new['access_token'], 'tools/list')->assertUnauthorized();
        $this->assertDatabaseHas('audit_logs', ['action' => 'ai.oauth.refresh_reuse_detected']);

        // PKCE نادرست
        $reg = $this->postJson(route('ai.oauth.register'), ['redirect_uris' => [self::REDIRECT]])->json();
        AiConnection::where('client_id', $reg['client_id'])->update(['status' => 'active']);
        [, $challenge] = $this->pkce();
        $params = ['response_type' => 'code', 'client_id' => $reg['client_id'], 'redirect_uri' => self::REDIRECT, 'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'scope' => 'mcp'];
        $res = $this->actingAs($this->admin)->post(route('ai.oauth.approve'), $params + ['decision' => 'approve']);
        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->postJson(route('ai.oauth.token'), ['grant_type' => 'authorization_code', 'client_id' => $reg['client_id'], 'code' => $q['code'],
            'redirect_uri' => self::REDIRECT, 'code_verifier' => Str::random(64)])->assertStatus(400)->assertJson(['error' => 'invalid_grant']);
    }

    public function test_admin_revoke_and_disable_cut_access_immediately(): void
    {
        [$connection, $tokens] = $this->connect('read');
        $this->mcp($tokens['access_token'], 'tools/list')->assertOk();

        $this->actingAs($this->admin)->post(route('admin.ai.connections.revoke', $connection))->assertRedirect();
        $this->app['auth']->forgetGuards();
        $this->mcp($tokens['access_token'], 'tools/list')->assertUnauthorized();

        [$c2, $t2] = $this->connect('read');
        $this->actingAs($this->admin)->post(route('admin.ai.connections.status', $c2), ['status' => 'disabled'])->assertRedirect();
        $this->app['auth']->forgetGuards();
        $this->mcp($t2['access_token'], 'tools/list')->assertUnauthorized();
    }

    public function test_sensitive_operation_requires_explicit_approval(): void
    {
        [$connection, $tokens] = $this->connect('read_write');
        $product = Product::firstOrFail();
        $plan = $product->activePlans()->first();
        $this->assertNotNull($plan, 'داده نمونه باید حداقل یک پلن داشته باشد');

        $names = collect($this->mcp($tokens['access_token'], 'tools/list')->json('result.tools'))->pluck('name');
        $this->assertContains('update_pricing', $names);

        $args = ['product_id' => $product->id, 'plan_id' => $plan->id, 'amount_toman' => 12_500_000, 'note' => 'تست تغییر قیمت'];

        $r = $this->mcp($tokens['access_token'], 'tools/call', ['name' => 'update_pricing', 'arguments' => $args], 5)->assertOk()->json('result');
        $this->assertSame('pending_approval', $r['structuredContent']['status'] ?? null, json_encode($r, JSON_UNESCAPED_UNICODE));
        $approval = AiApprovalRequest::firstOrFail();
        $this->assertSame('pending', $approval->status);

        // تکرار همان درخواست → همان کد (بدون درخواست تکراری)
        $this->mcp($tokens['access_token'], 'tools/call', ['name' => 'update_pricing', 'arguments' => $args], 6);
        $this->assertSame(1, AiApprovalRequest::count());

        // تأیید بدون تیک صریح رد می‌شود
        $this->actingAs($this->admin)->post(route('admin.ai.approvals.approve', $approval), [])->assertSessionHasErrors('confirm');
        $this->assertSame('pending', $approval->fresh()->status);

        $this->post(route('admin.ai.approvals.approve', $approval), ['confirm' => '1'])->assertRedirect();
        $this->assertContains($approval->fresh()->status, ['executed', 'failed']);
        $this->assertSame('executed', $approval->fresh()->status, (string) $approval->fresh()->error_message);
        // قیمت واقعاً با Snapshot جدید ثبت شده (تومان ورودی → ریال در DB)
        $this->assertSame(125_000_000, (int) $product->fresh()->currentPrice($plan->id)->amount);
        $this->assertDatabaseHas('ai_tool_executions', ['tool_name' => 'update_pricing', 'channel' => 'approval', 'status' => 'success']);

        // تأیید دوباره ممکن نیست
        $this->post(route('admin.ai.approvals.approve', $approval), ['confirm' => '1'])->assertSessionHas('error');
    }
}
