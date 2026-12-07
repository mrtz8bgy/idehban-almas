<?php

namespace App\AI\MCP;

use App\AI\Security\OAuthServer;
use App\Models\Ai\AiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * احراز هویت Bearer برای MCP (OAuth 2.1 Resource Server):
 *  - توکن فقط از هدر Authorization (نه Query String)
 *  - بررسی: وجود، نوع access، انقضا، ابطال، Audience (RFC 8707)، وضعیت اتصال و کاربر، مجوز ai.mcp.access
 *  - Rate Limit به ازای هر اتصال
 *  - خطای 401 همراه با WWW-Authenticate و resource_metadata (RFC 9728)؛ 403 برای کمبود Scope
 */
class AuthenticateMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('idehban-ai.enabled') || ! config('idehban-ai.mcp_enabled')) {
            return response()->json(['jsonrpc' => '2.0', 'error' => ['code' => -32000, 'message' => 'MCP server is disabled.']], 503);
        }

        $header = (string) $request->header('Authorization');
        if (! preg_match('/^Bearer\s+([A-Za-z0-9\-._~+\/]+=*)$/', $header, $m)) {
            return $this->unauthorized(null);
        }

        $token = AiToken::with(['connection', 'user'])->where('token_hash', AiToken::hash($m[1]))->where('type', 'access')->first();

        if (! $token || ! $token->isValid()) {
            return $this->unauthorized('invalid_token', 'The access token is invalid, expired or revoked.');
        }
        if (OAuthServer::normalizeResource($token->resource) !== OAuthServer::resource()) {
            return $this->unauthorized('invalid_token', 'The access token was issued for a different resource.');
        }

        $connection = $token->connection;
        $user = $token->user;
        if (! $connection || ! $connection->isUsable()) {
            return $this->unauthorized('invalid_token', 'The connection is disabled or expired.');
        }
        if (! $user || ! $user->isActive()) {
            return $this->unauthorized('invalid_token', 'The user account is inactive.');
        }
        if (! in_array(OAuthServer::SCOPE_MCP, $token->scopes ?? [], true)) {
            return $this->forbidden('insufficient_scope', 'The mcp scope is required.');
        }
        if (! $user->can('ai.mcp.access')) {
            return $this->forbidden('insufficient_scope', 'The user is not permitted to use the AI connector.');
        }

        $limit = (int) ($connection->rate_limit_per_minute ?: config('idehban-ai.rate_limit.mcp', 60));
        $key = 'ai-mcp:'.$connection->id.':'.$user->id;
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return response()->json([
                'jsonrpc' => '2.0',
                'error'   => ['code' => -32000, 'message' => 'Rate limit exceeded. Retry after '.RateLimiter::availableIn($key).' seconds.'],
            ], 429)->header('Retry-After', (string) RateLimiter::availableIn($key));
        }
        RateLimiter::hit($key, 60);

        // کاربر برای Gate/Audit این درخواست
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('ai_connection', $connection);
        $request->attributes->set('ai_token', $token);

        // به‌روزرسانی کم‌هزینه (حداکثر هر ۶۰ ثانیه)
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
            $connection->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        return $next($request);
    }

    public static function resourceMetadataUrl(): string
    {
        return route('ai.oauth.protected-resource');
    }

    protected function unauthorized(?string $error, ?string $description = null): Response
    {
        $params = ['realm="mcp"', 'resource_metadata="'.self::resourceMetadataUrl().'"'];
        if ($error) {
            $params[] = 'error="'.$error.'"';
            $params[] = 'error_description="'.$description.'"';
        }

        return response()->json(['jsonrpc' => '2.0', 'error' => ['code' => -32001, 'message' => 'Unauthorized: '.($description ?? 'Bearer token required.')]], 401)
            ->header('WWW-Authenticate', 'Bearer '.implode(', ', $params));
    }

    protected function forbidden(string $error, string $description): Response
    {
        return response()->json(['jsonrpc' => '2.0', 'error' => ['code' => -32003, 'message' => 'Forbidden: '.$description]], 403)
            ->header('WWW-Authenticate', 'Bearer realm="mcp", error="'.$error.'", scope="mcp", resource_metadata="'.self::resourceMetadataUrl().'"');
    }
}
