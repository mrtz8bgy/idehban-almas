<?php

namespace App\Http\Controllers\Admin\AI;

use App\AI\Security\OAuthServer;
use App\AI\Services\AiSettings;
use App\AI\Tools\ToolRegistry;
use App\Http\Controllers\AI\OAuthController;
use App\Http\Controllers\Controller;
use App\Models\Ai\AiConnection;
use App\Models\Ai\AiToolExecution;
use App\Models\User;
use App\Services\Core\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** مدیریت اتصال‌های OAuth (ChatGPT و سایر کلاینت‌های MCP) */
class ConnectionController extends Controller
{
    public const CHATGPT_REDIRECT = 'https://chatgpt.com/connector_platform_oauth_redirect';

    public function __construct(protected AuditService $audit) {}

    public function index(AiSettings $settings): View
    {
        $mcpUrl = config('idehban-ai.mcp_enabled') ? OAuthServer::resource() : null;
        $known = $settings->get('mcp.last_known_url');

        return view('admin.ai.connections.index', [
            'connections' => AiConnection::withCount(['tokens as active_tokens' => fn ($q) => $q->where('type', 'access')->whereNull('revoked_at')->where('expires_at', '>', now())])
                ->with('allowedUser:id,fullname')->latest('id')->paginate(20),
            'mcpUrl'      => $mcpUrl,
            'urls'        => $mcpUrl ? [
                'mcp'       => $mcpUrl,
                'resource'  => route('ai.oauth.protected-resource'),
                'metadata'  => route('ai.oauth.metadata'),
                'authorize' => config('idehban-ai.connector_enabled') ? route('ai.oauth.authorize') : null,
                'token'     => config('idehban-ai.connector_enabled') ? route('ai.oauth.token') : null,
            ] : [],
            'urlChanged'  => $mcpUrl && $known && $known !== $mcpUrl ? $known : null,
            'firstRun'    => $mcpUrl && ! $known,
        ]);
    }

    public function acknowledgeUrl(AiSettings $settings): RedirectResponse
    {
        $old = $settings->get('mcp.last_known_url');
        $settings->set(['mcp.last_known_url' => OAuthServer::resource()], auth()->id());
        $this->audit->record('ai.mcp_url.acknowledged', 'ai', null, ['url' => $old], ['url' => OAuthServer::resource()]);

        return back()->with('success', 'آدرس فعلی MCP به‌عنوان آدرس مرجع ثبت شد. اتصال‌های قبلی را در ChatGPT با آدرس جدید به‌روزرسانی کنید.');
    }

    public function create(ToolRegistry $registry): View
    {
        return view('admin.ai.connections.form', [
            'connection' => new AiConnection(['access_level' => 'read', 'redirect_uris' => [self::CHATGPT_REDIRECT]]),
            'tools'      => $registry->all(),
            'groups'     => ToolRegistry::GROUPS,
            'users'      => $this->eligibleUsers(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $creds = OAuthServer::generateCredentials($data['client_type'] === 'confidential');

        $connection = DB::transaction(function () use ($data, $creds, $request) {
            $c = AiConnection::create([
                'name'                  => $data['name'],
                'description'           => $data['description'] ?? null,
                'client_id'             => $creds['client_id'],
                'client_secret_hash'    => $creds['client_secret'] ? hash('sha256', $creds['client_secret']) : null,
                'registration_type'     => 'manual',
                'redirect_uris'         => $data['redirect_uris'],
                'status'                => AiConnection::STATUS_ACTIVE,
                'access_level'          => $data['access_level'],
                'allowed_tools'         => $data['allowed_tools'],
                'rate_limit_per_minute' => $data['rate_limit_per_minute'] ?? null,
                'expires_at'            => $data['expires_at'] ?? null,
                'allowed_user_id'       => $data['allowed_user_id'] ?? null,
                'registered_resource'   => OAuthServer::resource(),
                'created_by'            => $request->user()->id,
                'secret_rotated_at'     => $creds['client_secret'] ? now() : null,
            ]);
            $this->audit->record('ai.connection.created', 'ai', $c, [], ['name' => $c->name, 'access' => $c->access_level, 'tools' => $c->allowed_tools === null ? 'all' : count($c->allowed_tools)]);

            return $c;
        });

        return redirect()->route('admin.ai.connections.show', $connection)
            ->with('success', 'اتصال ایجاد شد. Client Secret فقط همین یک‌بار نمایش داده می‌شود؛ آن را در جای امن ذخیره کنید.')
            ->with('ai_secret', $creds['client_secret']);
    }

    public function show(AiConnection $connection, ToolRegistry $registry): View
    {
        return view('admin.ai.connections.show', [
            'connection' => $connection->load('allowedUser:id,fullname', 'creator:id,fullname'),
            'tools'      => $registry->all(),
            'groups'     => ToolRegistry::GROUPS,
            'users'      => $this->eligibleUsers(),
            'tokens'     => $connection->tokens()->with('user:id,fullname')->where('type', 'access')->latest('id')->take(15)->get(),
            'executions' => AiToolExecution::where('connection_id', $connection->id)->with('user:id,fullname')->latest('id')->take(20)->get(),
            'secret'     => session('ai_secret'),
            'mcpUrl'     => config('idehban-ai.mcp_enabled') ? OAuthServer::resource() : null,
        ]);
    }

    public function update(Request $request, AiConnection $connection): RedirectResponse
    {
        $data = $this->validated($request, false);
        $original = $connection->getOriginal();
        $downgraded = $connection->access_level === 'read_write' && $data['access_level'] === 'read';

        $connection->update([
            'name'                  => $data['name'],
            'description'           => $data['description'] ?? null,
            'redirect_uris'         => $data['redirect_uris'],
            'access_level'          => $data['access_level'],
            'allowed_tools'         => $data['allowed_tools'],
            'rate_limit_per_minute' => $data['rate_limit_per_minute'] ?? null,
            'expires_at'            => $data['expires_at'] ?? null,
            'allowed_user_id'       => $data['allowed_user_id'] ?? null,
        ]);
        [$old, $new] = AuditService::diff($connection, $original);
        if ($old !== []) {
            $this->audit->record('ai.connection.updated', 'ai', $connection, $old, $new);
        }

        return back()->with('success', 'تنظیمات اتصال ذخیره شد.'.($downgraded ? ' دسترسی نوشتن از همین لحظه برای همه توکن‌های این اتصال قطع شد.' : ''));
    }

    public function status(Request $request, AiConnection $connection): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'disabled'])]]);
        $from = $connection->status;
        $connection->update(['status' => $data['status']]);
        if ($data['status'] === 'disabled') {
            $connection->revokeAllTokens();
        }
        $this->audit->record('ai.connection.status', 'ai', $connection, ['status' => $from], ['status' => $data['status']]);

        return back()->with('success', $data['status'] === 'active' ? 'اتصال فعال شد.' : 'اتصال غیرفعال و همه توکن‌های آن باطل شد.');
    }

    public function rotate(AiConnection $connection): RedirectResponse
    {
        if (! $connection->isConfidential()) {
            return back()->with('error', 'این اتصال کلاینت عمومی (PKCE بدون Secret) است و Secret ندارد.');
        }
        $creds = OAuthServer::generateCredentials(true);
        $connection->update(['client_secret_hash' => hash('sha256', $creds['client_secret']), 'secret_rotated_at' => now()]);
        $connection->revokeAllTokens();
        $this->audit->record('ai.connection.secret_rotated', 'ai', $connection, [], ['tokens_revoked' => true]);

        return back()->with('success', 'Client Secret جدید ساخته شد و توکن‌های قبلی باطل شدند. Secret جدید را در تنظیمات ChatGPT جایگزین کنید.')
            ->with('ai_secret', $creds['client_secret']);
    }

    public function revokeTokens(AiConnection $connection): RedirectResponse
    {
        $n = $connection->revokeAllTokens();
        $this->audit->record('ai.connection.tokens_revoked', 'ai', $connection, [], ['count' => $n]);

        return back()->with('success', "{$n} توکن باطل شد. کاربر برای ادامه باید دوباره اتصال را تأیید کند.");
    }

    public function destroy(AiConnection $connection): RedirectResponse
    {
        $connection->revokeAllTokens();
        $connection->update(['status' => 'disabled']);
        $connection->delete();
        $this->audit->record('ai.connection.deleted', 'ai', $connection, ['name' => $connection->name], []);

        return redirect()->route('admin.ai.connections.index')->with('success', 'اتصال حذف و همه توکن‌های آن باطل شد.');
    }

    protected function validated(Request $request, bool $creating = true): array
    {
        $raw = collect(preg_split('/[\r\n]+/', (string) $request->input('redirect_uris_text')))->map(fn ($u) => trim($u))->filter()->values()->all();
        $request->merge(['redirect_uris' => $raw]);

        $data = $request->validate([
            'name'                  => ['required', 'string', 'max:150'],
            'description'           => ['nullable', 'string', 'max:500'],
            'client_type'           => [$creating ? 'required' : 'nullable', Rule::in(['confidential', 'public'])],
            'redirect_uris'         => ['required', 'array', 'min:1', 'max:5'],
            'redirect_uris.*'       => ['required', 'string', 'max:500', function ($attr, $value, $fail) {
                if (! OAuthController::validRedirectUri($value)) {
                    $fail('آدرس بازگشت باید https باشد (http فقط برای localhost).');
                }
            }],
            'access_level'          => ['required', Rule::in(['read', 'read_write'])],
            'tool_scope'            => ['required', Rule::in(['all', 'selected'])],
            'allowed_tools'         => ['nullable', 'array'],
            'allowed_tools.*'       => ['string', Rule::in(app(ToolRegistry::class)->all()->keys()->all())],
            'rate_limit_per_minute' => ['nullable', 'integer', 'min:5', 'max:600'],
            'expires_at'            => ['nullable', 'date', 'after:today'],
            'allowed_user_id'       => ['nullable', 'integer', 'exists:users,id'],
        ], ['redirect_uris.required' => 'حداقل یک آدرس بازگشت (Redirect URI) لازم است.']);

        $data['allowed_tools'] = $data['tool_scope'] === 'all' ? null : array_values($data['allowed_tools'] ?? []);

        return $data;
    }

    protected function eligibleUsers()
    {
        return User::where('status', 'active')->orderBy('fullname')->get(['id', 'fullname'])
            ->filter(fn (User $u) => $u->can('ai.mcp.access'))->pluck('fullname', 'id');
    }
}
