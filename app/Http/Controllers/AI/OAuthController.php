<?php

namespace App\Http\Controllers\AI;

use App\AI\Security\OAuthServer;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiConnection;
use App\Models\User;
use App\Notifications\AiNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Endpointهای OAuth 2.1 و Discovery برای اتصال ChatGPT (و هر کلاینت MCP استاندارد).
 * همه آدرس‌ها با URL Generator ساخته می‌شوند؛ تغییر دامنه/مسیر نصب نیازی به تغییر کد ندارد.
 */
class OAuthController extends Controller
{
    public function __construct(protected OAuthServer $server) {}

    /* ------------------------------------------------------------------ Discovery */

    /** RFC 9728 — Protected Resource Metadata */
    public function protectedResource(): JsonResponse
    {
        return $this->json([
            'resource'                 => OAuthServer::resource(),
            'authorization_servers'    => [OAuthServer::issuer()],
            'scopes_supported'         => OAuthServer::supportedScopes(),
            'bearer_methods_supported' => ['header'],
            'resource_name'            => setting('site_name', config('app.name')).' — MCP',
            'resource_documentation'   => route('public.home'),
        ]);
    }

    /** RFC 8414 — Authorization Server Metadata (هم در مسیر oauth-authorization-server و هم openid-configuration) */
    public function authorizationServer(): JsonResponse
    {
        $meta = [
            'issuer'                                => OAuthServer::issuer(),
            'authorization_endpoint'                => route('ai.oauth.authorize'),
            'token_endpoint'                        => route('ai.oauth.token'),
            'revocation_endpoint'                   => route('ai.oauth.revoke'),
            'response_types_supported'              => ['code'],
            'response_modes_supported'              => ['query'],
            'grant_types_supported'                 => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported'      => ['S256'],
            'token_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post', 'none'],
            'revocation_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post', 'none'],
            'scopes_supported'                      => OAuthServer::supportedScopes(),
            'subject_types_supported'               => ['public'],
            'client_id_metadata_document_supported' => false,
            'authorization_response_iss_parameter_supported' => true,
            'service_documentation'                 => route('public.home'),
        ];
        if (config('idehban-ai.oauth.dynamic_registration')) {
            $meta['registration_endpoint'] = route('ai.oauth.register');
        }

        return $this->json($meta);
    }

    /* ------------------------------------------------------------------ Dynamic Client Registration (RFC 7591) */

    public function register(Request $request): JsonResponse
    {
        if (! config('idehban-ai.oauth.dynamic_registration')) {
            return $this->error('invalid_request', 'Dynamic client registration is disabled.', 400);
        }

        $data = $request->json()->all() ?: $request->all();
        $v = Validator::make($data, [
            'redirect_uris'   => ['required', 'array', 'min:1', 'max:5'],
            'redirect_uris.*' => ['required', 'string', 'max:500'],
            'client_name'     => ['nullable', 'string', 'max:150'],
            'token_endpoint_auth_method' => ['nullable', 'in:none,client_secret_basic,client_secret_post'],
            'grant_types'     => ['nullable', 'array'],
            'response_types'  => ['nullable', 'array'],
            'scope'           => ['nullable', 'string', 'max:200'],
        ]);
        if ($v->fails()) {
            return $this->error('invalid_client_metadata', implode(' ', $v->errors()->all()), 400);
        }
        foreach ($data['redirect_uris'] as $uri) {
            if (! self::validRedirectUri($uri)) {
                return $this->error('invalid_redirect_uri', 'Redirect URIs must use https (or http on localhost) and must not contain fragments.', 400);
            }
        }

        $method = $data['token_endpoint_auth_method'] ?? 'none';
        $creds = OAuthServer::generateCredentials($method !== 'none');
        $pending = (bool) config('idehban-ai.oauth.dcr_requires_approval', true);

        $connection = AiConnection::create([
            'name'                => Str::limit($data['client_name'] ?? 'کلاینت ثبت پویا', 140, ''),
            'description'         => 'ثبت خودکار (Dynamic Client Registration) از IP '.$request->ip(),
            'client_id'           => $creds['client_id'],
            'client_secret_hash'  => $creds['client_secret'] ? hash('sha256', $creds['client_secret']) : null,
            'registration_type'   => 'dynamic',
            'redirect_uris'       => array_values($data['redirect_uris']),
            'client_metadata'     => collect($data)->only(['client_name', 'client_uri', 'logo_uri', 'grant_types', 'response_types', 'token_endpoint_auth_method', 'software_id', 'software_version'])->all(),
            'status'              => $pending ? AiConnection::STATUS_PENDING : AiConnection::STATUS_ACTIVE,
            'access_level'        => 'read',
            'registered_resource' => OAuthServer::resource(),
        ]);

        audit('ai.connection.registered', 'ai', $connection, [], ['client' => $connection->name, 'type' => 'dynamic', 'status' => $connection->status]);

        if ($pending) {
            User::query()->where('status', 'active')->get()->filter(fn (User $u) => $u->can('ai.connection.manage'))
                ->each(fn (User $u) => $u->notify(new AiNotification(
                    'اتصال جدید هوش مصنوعی در انتظار تأیید',
                    "کلاینت «{$connection->name}» برای اتصال به MCP ثبت شد و تا تأیید شما غیرفعال است.",
                    route('admin.ai.connections.show', $connection), 'warning',
                )));
        }

        return $this->json(array_filter([
            'client_id'                  => $connection->client_id,
            'client_secret'              => $creds['client_secret'],
            'client_id_issued_at'        => now()->timestamp,
            'client_secret_expires_at'   => $creds['client_secret'] ? 0 : null,
            'client_name'                => $connection->name,
            'redirect_uris'              => $connection->redirect_uris,
            'grant_types'                => ['authorization_code', 'refresh_token'],
            'response_types'             => ['code'],
            'token_endpoint_auth_method' => $method,
            'scope'                      => implode(' ', OAuthServer::supportedScopes()),
        ], fn ($v) => $v !== null), 201);
    }

    /* ------------------------------------------------------------------ Authorization Endpoint */

    public function authorize(Request $request): Response
    {
        [$connection, $params, $error] = $this->validateAuthorizeRequest($request);
        if ($error !== null) {
            return $error;
        }

        return response()->view('ai.oauth.authorize', [
            'connection' => $connection,
            'params'     => $params,
            'user'       => $request->user(),
            'scopes'     => $params['scopes'],
            'resource'   => $params['resource'],
        ])->header('X-Frame-Options', 'DENY')->header('Cache-Control', 'no-store');
    }

    public function approve(Request $request): Response
    {
        [$connection, $params, $error] = $this->validateAuthorizeRequest($request);
        if ($error !== null) {
            return $error;
        }

        if ($request->input('decision') !== 'approve') {
            audit('ai.oauth.denied', 'ai', $connection, [], ['user_id' => $request->user()->id]);

            return $this->redirectWithError($params, 'access_denied', 'The user denied the request.');
        }

        $code = $this->server->issueCode($connection, $request->user(), $params['redirect_uri'], $params['code_challenge'], $params['scopes'], $params['resource']);
        audit('ai.oauth.authorized', 'ai', $connection, [], ['user_id' => $request->user()->id, 'scopes' => $params['scopes']]);

        return redirect()->away($this->appendQuery($params['redirect_uri'], array_filter(['code' => $code, 'state' => $params['state'], 'iss' => OAuthServer::issuer()], fn ($v) => $v !== null)));
    }

    /**
     * @return array{0: ?AiConnection, 1: array, 2: ?Response}
     */
    protected function validateAuthorizeRequest(Request $request): array
    {
        $in = $request->only(['response_type', 'client_id', 'redirect_uri', 'code_challenge', 'code_challenge_method', 'state', 'scope', 'resource']);
        $connection = isset($in['client_id']) ? AiConnection::where('client_id', (string) $in['client_id'])->first() : null;

        // تا وقتی redirect_uri معتبر نشده، هرگز Redirect نمی‌کنیم (جلوگیری از Open Redirect)
        if (! $connection) {
            return [null, [], $this->errorPage('کلاینت (client_id) نامعتبر است.')];
        }
        $redirect = (string) ($in['redirect_uri'] ?? '');
        if ($redirect === '' || ! $connection->hasRedirectUri($redirect)) {
            return [null, [], $this->errorPage('آدرس بازگشت (redirect_uri) برای این اتصال ثبت نشده است.')];
        }

        $params = [
            'client_id'      => $connection->client_id,
            'redirect_uri'   => $redirect,
            'state'          => isset($in['state']) ? (string) $in['state'] : null,
            'code_challenge' => (string) ($in['code_challenge'] ?? ''),
            'scope'          => (string) ($in['scope'] ?? ''),
            'scopes'         => OAuthServer::parseScopes($in['scope'] ?? null),
            'resource'       => OAuthServer::normalizeResource($in['resource'] ?? OAuthServer::resource()),
        ];

        if (($in['response_type'] ?? '') !== 'code') {
            return [null, $params, $this->redirectWithError($params, 'unsupported_response_type', 'Only response_type=code is supported.')];
        }
        if (($in['code_challenge_method'] ?? '') !== 'S256' || ! preg_match('/^[A-Za-z0-9\-_]{43,128}$/', $params['code_challenge'])) {
            return [null, $params, $this->redirectWithError($params, 'invalid_request', 'PKCE with code_challenge_method=S256 is required.')];
        }
        if (! in_array(OAuthServer::SCOPE_MCP, $params['scopes'], true)) {
            return [null, $params, $this->redirectWithError($params, 'invalid_scope', 'The mcp scope is required.')];
        }
        if ($params['resource'] !== OAuthServer::resource()) {
            return [null, $params, $this->redirectWithError($params, 'invalid_target', 'Unknown resource.')];
        }
        if (! config('idehban-ai.connector_enabled') || ! config('idehban-ai.mcp_enabled')) {
            return [null, $params, $this->errorPage('اتصال دستیارهای هوش مصنوعی در حال حاضر غیرفعال است.')];
        }
        if ($connection->status === AiConnection::STATUS_PENDING) {
            return [null, $params, $this->errorPage('این اتصال هنوز توسط مدیر سامانه تأیید نشده است. پس از تأیید در پنل («مدیریت هوش مصنوعی ← اتصال‌ها و توکن‌ها») دوباره تلاش کنید.')];
        }
        if (! $connection->isUsable()) {
            return [null, $params, $this->redirectWithError($params, 'unauthorized_client', 'This client is disabled or expired.')];
        }

        $user = $request->user();
        if (! $user->isActive() || ! $user->can('ai.mcp.access')) {
            return [null, $params, $this->errorPage('حساب کاربری شما مجوز «اتصال ChatGPT به حساب کاربری» (ai.mcp.access) را ندارد. با مدیر سامانه تماس بگیرید.')];
        }
        if ($connection->allowed_user_id && $connection->allowed_user_id !== $user->id) {
            return [null, $params, $this->errorPage('این اتصال فقط برای کاربر مشخص‌شده توسط مدیر قابل استفاده است.')];
        }

        return [$connection, $params, null];
    }

    /* ------------------------------------------------------------------ Token Endpoint */

    public function token(Request $request): JsonResponse
    {
        [$clientId, $secret] = $this->clientCredentials($request);
        $connection = $this->server->authenticateClient($clientId, $secret);
        if (! $connection) {
            return $this->error('invalid_client', 'Client authentication failed.', 401);
        }
        if (! $connection->isUsable()) {
            return $this->error('unauthorized_client', 'This client is disabled, pending approval, or expired.', 400);
        }

        $grant = (string) $request->input('grant_type');
        if ($grant === 'authorization_code') {
            foreach (['code', 'redirect_uri', 'code_verifier'] as $f) {
                if (! is_string($request->input($f)) || $request->input($f) === '') {
                    return $this->error('invalid_request', "Missing {$f}.", 400);
                }
            }
            [$tokens, $err] = $this->server->exchangeCode($connection, $request->input('code'), $request->input('redirect_uri'), $request->input('code_verifier'), $request->input('resource'), $request->ip());
        } elseif ($grant === 'refresh_token') {
            if (! is_string($request->input('refresh_token'))) {
                return $this->error('invalid_request', 'Missing refresh_token.', 400);
            }
            [$tokens, $err] = $this->server->refresh($connection, $request->input('refresh_token'), $request->input('scope'), $request->ip());
        } else {
            return $this->error('unsupported_grant_type', 'Supported: authorization_code, refresh_token.', 400);
        }

        if ($err) {
            return $this->error($err, match ($err) {
                'invalid_target' => 'The resource does not match the authorization.',
                'invalid_scope'  => 'Requested scope exceeds the original grant.',
                default          => 'The grant is invalid, expired, revoked or was already used.',
            }, 400);
        }

        return $this->json($tokens);
    }

    /** RFC 7009 — همیشه 200 (حتی برای توکن ناشناخته) */
    public function revoke(Request $request): JsonResponse
    {
        [$clientId, $secret] = $this->clientCredentials($request);
        $connection = $this->server->authenticateClient($clientId, $secret);
        if (! $connection) {
            return $this->error('invalid_client', 'Client authentication failed.', 401);
        }
        if (is_string($request->input('token'))) {
            $this->server->revoke($connection, $request->input('token'));
        }

        return $this->json([]);
    }

    /* ------------------------------------------------------------------ Helpers */

    protected function clientCredentials(Request $request): array
    {
        $header = (string) $request->header('Authorization');
        if (str_starts_with($header, 'Basic ')) {
            $decoded = base64_decode(substr($header, 6), true) ?: '';
            if (str_contains($decoded, ':')) {
                [$id, $secret] = explode(':', $decoded, 2);

                return [urldecode($id), urldecode($secret)];
            }
        }

        return [$request->input('client_id'), $request->input('client_secret')];
    }

    public static function validRedirectUri(string $uri): bool
    {
        $p = parse_url($uri);
        if (! is_array($p) || empty($p['scheme']) || empty($p['host']) || isset($p['fragment'])) {
            return false;
        }
        if ($p['scheme'] === 'https') {
            return true;
        }

        return $p['scheme'] === 'http' && in_array($p['host'], ['localhost', '127.0.0.1', '[::1]'], true);
    }

    protected function redirectWithError(array $params, string $error, string $description): RedirectResponse
    {
        return redirect()->away($this->appendQuery($params['redirect_uri'], array_filter([
            'error' => $error, 'error_description' => $description, 'state' => $params['state'] ?? null, 'iss' => OAuthServer::issuer(),
        ], fn ($v) => $v !== null)));
    }

    protected function appendQuery(string $uri, array $query): string
    {
        return $uri.(str_contains($uri, '?') ? '&' : '?').http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    protected function errorPage(string $message): Response
    {
        return response()->view('ai.oauth.error', ['message' => $message], 400);
    }

    protected function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data === [] ? (object) [] : $data, $status, [
            'Cache-Control' => 'no-store',
            'Pragma'        => 'no-cache',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    protected function error(string $code, string $description, int $status): JsonResponse
    {
        $res = $this->json(['error' => $code, 'error_description' => $description], $status);
        if ($status === 401) {
            $res->header('WWW-Authenticate', 'Basic realm="oauth"');
        }

        return $res;
    }
}
