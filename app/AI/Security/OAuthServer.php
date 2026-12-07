<?php

namespace App\AI\Security;

use App\Models\Ai\AiConnection;
use App\Models\Ai\AiOAuthCode;
use App\Models\Ai\AiToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * سرور مجوزدهی OAuth 2.1 مستقل (بدون Passport — به دلیل نیاز Passport به ext-sodium/JWT):
 *  - Authorization Code + PKCE (فقط S256) — الزام MCP و ChatGPT
 *  - Refresh Token با چرخش (Rotation) و تشخیص استفاده مجدد (ابطال کل زنجیره)
 *  - توکن‌های Opaque تصادفی ۲۵۶ بیتی؛ فقط hash SHA-256 در دیتابیس
 *  - اتصال توکن به Resource (RFC 8707) — توکن صادرشده برای آدرس دیگر پذیرفته نمی‌شود
 */
class OAuthServer
{
    public const SCOPE_MCP = 'mcp';
    public const SCOPE_OFFLINE = 'offline_access';

    public static function issuer(): string
    {
        return rtrim(url('/'), '/');
    }

    /** آدرس متعارف منبع MCP (برای RFC 8707 و Protected Resource Metadata) */
    public static function resource(): string
    {
        return rtrim(route('ai.mcp'), '/');
    }

    public static function normalizeResource(?string $resource): string
    {
        return rtrim((string) $resource, '/');
    }

    public static function supportedScopes(): array
    {
        return [self::SCOPE_MCP, self::SCOPE_OFFLINE];
    }

    /** @return string[] */
    public static function parseScopes(?string $scope): array
    {
        $requested = array_values(array_unique(array_filter(preg_split('/\s+/', trim((string) $scope)) ?: [])));
        if ($requested === []) {
            return [self::SCOPE_MCP];
        }

        return array_values(array_intersect($requested, self::supportedScopes()));
    }

    public static function verifyPkce(string $verifier, string $challenge): bool
    {
        if (! preg_match('/^[A-Za-z0-9\-._~]{43,128}$/', $verifier)) {
            return false;
        }
        $computed = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return hash_equals($challenge, $computed);
    }

    public function issueCode(AiConnection $connection, User $user, string $redirectUri, string $challenge, array $scopes, string $resource): string
    {
        $plain = Str::random(64);
        AiOAuthCode::create([
            'code_hash'             => AiToken::hash($plain),
            'connection_id'         => $connection->id,
            'user_id'               => $user->id,
            'redirect_uri'          => $redirectUri,
            'code_challenge'        => $challenge,
            'code_challenge_method' => 'S256',
            'scopes'                => $scopes,
            'resource'              => $resource,
            'expires_at'            => now()->addSeconds(config('idehban-ai.oauth.code_ttl', 600)),
        ]);

        return $plain;
    }

    /**
     * تبادل کد با توکن — یک‌بار مصرف (قفل ردیف + used_at). استفاده مجدد کد = ابطال توکن‌های صادرشده از آن.
     *
     * @return array{0: ?array, 1: ?string} [پاسخ توکن، کد خطا]
     */
    public function exchangeCode(AiConnection $connection, string $code, string $redirectUri, string $verifier, ?string $resource, ?string $ip): array
    {
        return DB::transaction(function () use ($connection, $code, $redirectUri, $verifier, $resource, $ip) {
            $row = AiOAuthCode::where('code_hash', AiToken::hash($code))->lockForUpdate()->first();

            if (! $row || $row->connection_id !== $connection->id) {
                return [null, 'invalid_grant'];
            }
            if ($row->used_at) {
                // تلاش بازپخش (Replay) — ابطال توکن‌های این کاربر/اتصال که پس از استفاده کد صادر شده‌اند
                AiToken::where('connection_id', $connection->id)->where('user_id', $row->user_id)
                    ->where('created_at', '>=', $row->used_at)->update(['revoked_at' => now()]);

                return [null, 'invalid_grant'];
            }
            if ($row->expires_at->isPast() || ! hash_equals($row->redirect_uri, $redirectUri) || ! self::verifyPkce($verifier, $row->code_challenge)) {
                return [null, 'invalid_grant'];
            }
            if ($resource !== null && self::normalizeResource($resource) !== self::normalizeResource($row->resource)) {
                return [null, 'invalid_target'];
            }

            $row->update(['used_at' => now()]);
            $user = User::find($row->user_id);
            if (! $user || ! $user->isActive()) {
                return [null, 'invalid_grant'];
            }

            return [$this->issueTokens($connection, $user, $row->scopes, $row->resource, null, $ip), null];
        });
    }

    /** @return array{0: ?array, 1: ?string} */
    public function refresh(AiConnection $connection, string $refreshToken, ?string $scope, ?string $ip): array
    {
        return DB::transaction(function () use ($connection, $refreshToken, $scope, $ip) {
            $old = AiToken::where('token_hash', AiToken::hash($refreshToken))->where('type', 'refresh')->lockForUpdate()->first();

            if (! $old || $old->connection_id !== $connection->id) {
                return [null, 'invalid_grant'];
            }
            if ($old->revoked_at !== null) {
                // استفاده مجدد از Refresh Token چرخیده‌شده → احتمال سرقت؛ ابطال همه توکن‌های این کاربر در این اتصال
                AiToken::where('connection_id', $connection->id)->where('user_id', $old->user_id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                audit('ai.oauth.refresh_reuse_detected', 'ai', $connection, [], ['user_id' => $old->user_id]);

                return [null, 'invalid_grant'];
            }
            if ($old->expires_at->isPast()) {
                return [null, 'invalid_grant'];
            }

            $scopes = $old->scopes;
            if ($scope !== null && trim($scope) !== '') {
                $requested = self::parseScopes($scope);
                if (array_diff($requested, $old->scopes) !== []) {
                    return [null, 'invalid_scope'];
                }
                $scopes = $requested;
            }

            $user = User::find($old->user_id);
            if (! $user || ! $user->isActive() || ! $user->can('ai.mcp.access')) {
                return [null, 'invalid_grant'];
            }

            $old->update(['revoked_at' => now()]);
            // توکن‌های دسترسی فرزند refresh قبلی نیز باطل می‌شوند
            AiToken::where('parent_id', $old->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

            return [$this->issueTokens($connection, $user, $scopes, $old->resource, $old->id, $ip), null];
        });
    }

    protected function issueTokens(AiConnection $connection, User $user, array $scopes, string $resource, ?int $parentRefreshId, ?string $ip): array
    {
        $accessTtl = (int) config('idehban-ai.oauth.access_token_ttl', 3600);
        $access = 'iam_at_'.Str::random(48);

        $refreshRow = null;
        $refresh = null;
        if (in_array(self::SCOPE_OFFLINE, $scopes, true)) {
            $refresh = 'iam_rt_'.Str::random(48);
            $refreshRow = AiToken::create([
                'connection_id' => $connection->id, 'user_id' => $user->id, 'type' => 'refresh',
                'token_hash' => AiToken::hash($refresh), 'scopes' => $scopes, 'resource' => $resource,
                'parent_id' => $parentRefreshId,
                'expires_at' => now()->addSeconds((int) config('idehban-ai.oauth.refresh_token_ttl')), 'ip' => $ip,
            ]);
        }

        AiToken::create([
            'connection_id' => $connection->id, 'user_id' => $user->id, 'type' => 'access',
            'token_hash' => AiToken::hash($access), 'scopes' => $scopes, 'resource' => $resource,
            'parent_id' => $refreshRow?->id,
            'expires_at' => now()->addSeconds($accessTtl), 'ip' => $ip,
        ]);

        $connection->forceFill(['last_used_at' => now()])->save();

        return array_filter([
            'access_token'  => $access,
            'token_type'    => 'Bearer',
            'expires_in'    => $accessTtl,
            'refresh_token' => $refresh,
            'scope'         => implode(' ', $scopes),
        ], fn ($v) => $v !== null);
    }

    public function revoke(AiConnection $connection, string $token): void
    {
        $row = AiToken::where('token_hash', AiToken::hash($token))->where('connection_id', $connection->id)->first();
        if (! $row) {
            return;
        }
        $row->update(['revoked_at' => now()]);
        AiToken::where('parent_id', $row->id)->update(['revoked_at' => now()]);
    }

    /** اعتبارسنجی کلاینت در Token Endpoint (client_secret_basic / client_secret_post / none) */
    public function authenticateClient(?string $clientId, ?string $secret): ?AiConnection
    {
        if (! $clientId) {
            return null;
        }
        $connection = AiConnection::where('client_id', $clientId)->first();
        if (! $connection) {
            return null;
        }
        if ($connection->isConfidential()) {
            if (! $secret || ! hash_equals($connection->client_secret_hash, AiToken::hash($secret))) {
                return null;
            }
        }

        return $connection;
    }

    /** ساخت کلاینت جدید — Secret فقط یک‌بار به مدیر نمایش داده می‌شود */
    public static function generateCredentials(bool $confidential = true): array
    {
        return [
            'client_id'     => 'iam_'.Str::lower(Str::random(24)),
            'client_secret' => $confidential ? 'iams_'.Str::random(48) : null,
        ];
    }
}
