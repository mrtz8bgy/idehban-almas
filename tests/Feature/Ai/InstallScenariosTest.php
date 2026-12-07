<?php

namespace Tests\Feature\Ai;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * سناریوهای نصب: همه آدرس‌های OAuth/MCP باید از درخواست جاری ساخته شوند — بدون تغییر کد هنگام تغییر دامنه یا مسیر.
 * زیرپوشه با SCRIPT_NAME شبیه‌سازی می‌شود (همان رفتار Apache/Nginx روی هاست اشتراکی).
 */
class InstallScenariosTest extends TestCase
{
    use RefreshDatabase;

    public static function scenarios(): array
    {
        return [
            'live subdirectory /almas' => ['usecode.ir', '/almas', true],
            'new subdirectory path'    => ['usecode.ir', '/apps/idehban', true],
            'domain root'              => ['idehban.example', '', true],
            'subdomain'                => ['crm.idehban.example', '', true],
            'new domain plain http'    => ['new-domain.test', '', false],
            'XAMPP localhost/…/public' => ['localhost', '/idehban-almas/public', false],
        ];
    }

    protected function server(string $host, string $base, bool $https): array
    {
        return array_filter([
            'HTTP_HOST'       => $host,
            'HTTPS'           => $https ? 'on' : null,
            'SERVER_PORT'     => $https ? 443 : 80,
            'SCRIPT_NAME'     => $base.'/index.php',
            'SCRIPT_FILENAME' => public_path('index.php'),
            'PHP_SELF'        => $base.'/index.php',
        ], fn ($v) => $v !== null);
    }

    /** @dataProvider scenarios */
    public function test_oauth_and_mcp_urls_follow_installation(string $host, string $base, bool $https): void
    {
        $root = ($https ? 'https://' : 'http://').$host.$base;
        $srv = $this->server($host, $base, $https);

        $pr = $this->call('GET', $root.'/.well-known/oauth-protected-resource', [], [], [], $srv)->assertOk()->json();
        $this->assertSame($root.'/mcp', $pr['resource']);
        $this->assertSame([$root], $pr['authorization_servers']);

        $as = $this->call('GET', $root.'/.well-known/oauth-authorization-server', [], [], [], $srv)->assertOk()->json();
        $this->assertSame($root, $as['issuer']);
        $this->assertSame($root.'/oauth/authorize', $as['authorization_endpoint']);
        $this->assertSame($root.'/oauth/token', $as['token_endpoint']);

        // مسیر «path-appending» برای issuer دارای مسیر (MCP spec) داخل خود برنامه پاسخ می‌دهد
        $oidc = $this->call('GET', $root.'/.well-known/openid-configuration', [], [], [], $srv)->assertOk()->json();
        $this->assertSame($root, $oidc['issuer']);

        $res = $this->call('POST', $root.'/mcp', [], [], [], $srv + ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json, text/event-stream'],
            json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']));
        $res->assertUnauthorized();
        $this->assertStringContainsString('resource_metadata="'.$root.'/.well-known/oauth-protected-resource"', $res->headers->get('WWW-Authenticate'));
    }

    /** @dataProvider scenarios */
    public function test_chatbot_widget_endpoints_follow_installation(string $host, string $base, bool $https): void
    {
        // رگرسیون: route(..., false) پیشوند زیرپوشه را حذف می‌کرد و ویجت در XAMPP/زیرپوشه به 404 می‌خورد
        app(\App\AI\Services\AiSettings::class)->set(['chatbot.enabled' => true]);
        $root = ($https ? 'https://' : 'http://').$host.$base;
        $srv = $this->server($host, $base, $https);

        $html = $this->call('GET', $root.'/?ref=install-test', [], [], [], $srv)->assertOk()->getContent();
        foreach (['session', 'message', 'lead', 'reset'] as $ep) {
            $this->assertStringContainsString(json_encode($base.'/ai/chatbot/'.$ep), $html, "widget {$ep} URL must include install path");
        }
        $this->call('GET', $root.'/ai/chatbot/session', [], [], [], $srv)->assertOk()->assertJson(['enabled' => true]);
    }

    public function test_reverse_proxy_forwarded_headers(): void
    {
        // درخواست از پروکسی داخلی؛ آدرس عمومی از X-Forwarded-* (فقط چون پروکسی مورد اعتماد است)
        $srv = [
            'REMOTE_ADDR' => '10.0.0.2', 'HTTP_HOST' => '10.0.0.5:8080', 'SERVER_PORT' => 8080,
            'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_HOST' => 'usecode.ir', 'HTTP_X_FORWARDED_PORT' => '443',
            'HTTP_X_FORWARDED_PREFIX' => '/almas',
        ];
        $pr = $this->call('GET', 'http://10.0.0.5:8080/.well-known/oauth-protected-resource', [], [], [], $srv)->assertOk()->json();
        $this->assertSame('https://usecode.ir/almas/mcp', $pr['resource']);
    }

    public function test_ai_master_switch_off_registers_nothing(): void
    {
        // تأیید ساختاری: routes/ai.php فقط وقتی idehban-ai.enabled روشن است بارگذاری می‌شود
        $provider = file_get_contents(app_path('Providers/AiServiceProvider.php'));
        $this->assertMatchesRegularExpression("/config\\('idehban-ai\\.enabled'\\)/", $provider);
        $this->assertStringNotContainsString('usecode.ir', file_get_contents(base_path('routes/ai.php')));
        $this->assertDoesNotMatchRegularExpression("#['\"]/?almas#", file_get_contents(base_path('routes/ai.php')));
    }
}
