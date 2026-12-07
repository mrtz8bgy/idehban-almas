<?php

namespace Tests\Feature\Ai;

use App\Models\Ai\AiConnection;
use App\Models\Ai\AiKnowledgeDocument;
use App\Models\Ai\AiProvider;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** پنل «مدیریت هوش مصنوعی»: دسترسی، نمایش صفحات و عدم افشای کلید API */
class AiAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('mobile', '09120000000')->firstOrFail();
    }

    protected function pages(): array
    {
        return [
            route('admin.ai.dashboard'), route('admin.ai.assistant.index'), route('admin.ai.connections.index'),
            route('admin.ai.connections.create'), route('admin.ai.tools.index'), route('admin.ai.tools.show', 'get_statistics'),
            route('admin.ai.approvals.index'), route('admin.ai.providers.index'), route('admin.ai.providers.create'),
            route('admin.ai.knowledge.index'), route('admin.ai.knowledge.create'), route('admin.ai.chatbot.edit'),
            route('admin.ai.conversations.index'), route('admin.ai.conversations.index', ['tab' => 'assistant']), route('admin.ai.usage.index'),
        ];
    }

    public function test_super_admin_sees_all_ai_pages(): void
    {
        $this->actingAs($this->admin);
        foreach ($this->pages() as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('ai.admin.dashboard'))->assertRedirect(route('admin.ai.dashboard'));
    }

    public function test_user_without_ai_permissions_gets_403(): void
    {
        $role = Role::create(['name' => 'no_ai_test', 'title' => 'بدون AI']);
        $user = User::create(['fullname' => 'بدون مجوز', 'mobile' => '09350000009', 'password' => 'Passw0rd123', 'status' => 'active']);
        $user->roles()->sync([$role->id]);
        $this->actingAs($user);

        foreach ($this->pages() as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post(route('admin.ai.assistant.message'), ['message' => 'سلام'])->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.ai.dashboard'))->assertRedirect(route('login'));
    }

    public function test_provider_api_key_is_encrypted_and_never_rendered(): void
    {
        $this->actingAs($this->admin);
        $key = 'sk-test-'.str_repeat('A', 30).'WXYZ';

        $this->post(route('admin.ai.providers.store'), [
            'name' => 'OpenAI', 'driver' => 'openai', 'api_key' => $key, 'is_active' => 1, 'is_default' => 1, 'default_model' => 'gpt-4o-mini',
        ])->assertRedirect(route('admin.ai.providers.index'));

        $provider = AiProvider::firstOrFail();
        $raw = \DB::table('ai_providers')->where('id', $provider->id)->value('api_key');
        $this->assertNotSame($key, $raw);
        $this->assertStringNotContainsString('AAAAAAAAAA', $raw);
        $this->assertSame($key, $provider->api_key);

        $this->get(route('admin.ai.providers.index'))->assertOk()->assertDontSee($key)->assertSee('WXYZ');
        $this->get(route('admin.ai.providers.edit', $provider))->assertOk()->assertDontSee($key);

        // ویرایش بدون کلید = کلید قبلی حفظ شود
        $this->put(route('admin.ai.providers.update', $provider), ['name' => 'OpenAI 2', 'driver' => 'openai', 'api_key' => '', 'is_active' => 1, 'is_default' => 1])->assertRedirect();
        $this->assertSame($key, $provider->fresh()->api_key);

        $audit = \DB::table('audit_logs')->where('action', 'like', 'ai.provider.%')->get();
        $this->assertCount(2, $audit);
        foreach ($audit as $row) {
            $this->assertStringNotContainsString($key, (string) $row->new_values);
        }
    }

    public function test_manual_connection_secret_shown_once_and_stored_hashed(): void
    {
        $this->actingAs($this->admin);
        $res = $this->post(route('admin.ai.connections.store'), [
            'name' => 'ChatGPT مدیر', 'client_type' => 'confidential', 'redirect_uris_text' => "https://chatgpt.com/connector_platform_oauth_redirect",
            'access_level' => 'read', 'tool_scope' => 'selected', 'allowed_tools' => ['get_statistics', 'search_site'],
        ]);
        $c = AiConnection::firstOrFail();
        $res->assertRedirect(route('admin.ai.connections.show', $c));
        $secret = session('ai_secret');
        $this->assertStringStartsWith('iams_', $secret);
        $this->assertSame(hash('sha256', $secret), $c->client_secret_hash);
        $this->assertSame(['get_statistics', 'search_site'], $c->allowed_tools);
        $this->assertSame('active', $c->status);

        // صفحه مقصد ریدایرکت Secret را یک‌بار نشان می‌دهد؛ بازدید بعدی دیگر نه
        $this->get(route('admin.ai.connections.show', $c))->assertOk()->assertSee($secret);
        $this->get(route('admin.ai.connections.show', $c))->assertOk()->assertDontSee($secret);

        // آدرس بازگشت ناامن رد شود
        $this->post(route('admin.ai.connections.store'), [
            'name' => 'bad', 'client_type' => 'public', 'redirect_uris_text' => 'http://evil.example/cb', 'access_level' => 'read', 'tool_scope' => 'all',
        ])->assertSessionHasErrors('redirect_uris.0');
    }

    public function test_tool_can_be_disabled_but_sensitive_approval_cannot(): void
    {
        $this->actingAs($this->admin);
        $this->put(route('admin.ai.tools.update', 'update_pricing'), ['is_enabled' => 1, 'requires_approval' => 0])->assertRedirect();
        $this->assertTrue((bool) \DB::table('ai_tools')->where('name', 'update_pricing')->value('requires_approval'));

        $this->put(route('admin.ai.tools.update', 'get_statistics'), ['is_enabled' => 0])->assertRedirect();
        $this->assertFalse(app(\App\AI\Tools\ToolRegistry::class)->isEnabled(app(\App\AI\Tools\ToolRegistry::class)->find('get_statistics')));
        $this->get(route('admin.ai.tools.show', 'does_not_exist'))->assertNotFound();
    }

    public function test_tool_panel_test_runs_real_tool(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.ai.tools.test', 'get_statistics'), ['arguments' => '{"topic":"customers"}'])->assertRedirect()->assertSessionHas('tool_test.status', 'success');
        $this->post(route('admin.ai.tools.test', 'get_statistics'), ['arguments' => '{}'])->assertSessionHas('tool_test.status', 'validation_error');
        $this->post(route('admin.ai.tools.test', 'get_statistics'), ['arguments' => 'not json'])->assertSessionHas('error');
        $this->assertDatabaseHas('ai_tool_executions', ['tool_name' => 'get_statistics', 'channel' => 'panel_test', 'status' => 'success']);
    }

    public function test_knowledge_text_document_is_chunked_and_searchable_by_keyword(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.ai.knowledge.store'), [
            'title' => 'ساعات کاری', 'type' => 'text', 'visibility' => 'public', 'is_active' => 1,
            'content' => 'ساعات کاری پشتیبانی ایده‌بان الماس شنبه تا چهارشنبه از ساعت ۹ تا ۱۷ است. روزهای تعطیل رسمی پاسخگویی از طریق تیکت انجام می‌شود.',
        ])->assertRedirect(route('admin.ai.knowledge.index'));

        $doc = AiKnowledgeDocument::firstOrFail();
        $this->assertSame('ready', $doc->status);
        $this->assertGreaterThan(0, $doc->chunk_count);

        $this->from(route('admin.ai.knowledge.index'))
            ->post(route('admin.ai.knowledge.search'), ['query' => 'ساعات کاری پشتیبانی', 'public_only' => 1])
            ->assertRedirect(route('admin.ai.knowledge.index'))
            ->assertSessionHas('kb_search', fn ($r) => count($r['results']) > 0 && $r['results'][0]['title'] === 'ساعات کاری');
        // نتیجه جست‌وجو واقعاً در صفحه رندر می‌شود (متن قطعه + شماره منبع)
        $this->get(route('admin.ai.knowledge.index'))->assertOk()->assertSee('[منبع ۱]', false)->assertSee('شنبه تا چهارشنبه');
        $this->get(route('admin.ai.knowledge.edit', $doc))->assertOk();
    }

    public function test_budget_and_chatbot_settings_save(): void
    {
        $this->actingAs($this->admin);
        $this->put(route('admin.ai.usage.budget'), ['currency' => 'usd', 'monthly_budget' => 25, 'alert_percent' => 75, 'hard_stop' => 1])->assertRedirect();
        $settings = app(\App\AI\Services\AiSettings::class);
        $this->assertSame('USD', $settings->get('usage.currency'));
        $this->assertEquals(25.0, $settings->get('usage.monthly_budget'));

        $this->put(route('admin.ai.chatbot.update'), [
            'chatbot_enabled' => 1, 'chatbot_title' => 'دستیار', 'chatbot_welcome' => 'سلام', 'chatbot_fallback_message' => 'نمی‌دانم',
            'chatbot_consent_text' => 'موافقم', 'chatbot_session_message_limit' => 30, 'chatbot_daily_ip_limit' => 100, 'chatbot_show_prices' => 1, 'assistant_enabled' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($settings->get('chatbot.enabled'));
        $this->assertSame(30, $settings->get('chatbot.session_message_limit'));
    }
}
