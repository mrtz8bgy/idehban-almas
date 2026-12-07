@extends('layouts.admin')
@section('title', 'اتصال '.$connection->name)

@section('content')
    <div class="page-h">
        <div><h1>{{ $connection->name }} @include('admin.ai._status', ['s' => $connection->status])</h1><p>ثبت {{ $connection->registration_type === 'dynamic' ? 'پویا (DCR)' : 'دستی' }} در {{ j_date($connection->created_at, 'Y/m/d H:i') }} @if($connection->creator) توسط {{ $connection->creator->fullname }}@endif</p></div>
        <a href="{{ route('admin.ai.connections.index') }}" class="btn btn-sec">بازگشت</a>
    </div>
    @include('admin.ai._nav')

    @if($secret)
        <div class="toast ok static"><x-icon name="key"/><span>Client Secret (فقط همین یک‌بار نمایش داده می‌شود): <code class="act" dir="ltr" style="user-select:all">{{ $secret }}</code></span></div>
    @endif

    <div class="ai-two">
        <div class="card"><div class="card-h"><b>اطلاعات اتصال در ChatGPT</b></div><div class="card-b">
            <dl class="ai-kv">
                <dt>آدرس سرور MCP</dt><dd><code class="act" dir="ltr">{{ $mcpUrl ?? '—' }}</code></dd>
                <dt>Client ID</dt><dd><code class="act" dir="ltr" style="user-select:all">{{ $connection->client_id }}</code></dd>
                <dt>Client Secret</dt><dd>{{ $connection->isConfidential() ? 'ذخیره‌شده به‌صورت هش — قابل نمایش نیست' : 'ندارد (کلاینت عمومی PKCE)' }} @if($connection->secret_rotated_at)<small class="muted block">آخرین چرخش: {{ j_date($connection->secret_rotated_at, 'Y/m/d H:i') }}</small>@endif</dd>
                <dt>Redirect URIها</dt><dd dir="ltr" style="text-align:left">@foreach($connection->redirect_uris ?? [] as $u)<code class="act">{{ $u }}</code><br>@endforeach</dd>
                <dt>منبع ثبت‌شده</dt><dd dir="ltr" style="text-align:left">{{ $connection->registered_resource ?? '—' }}</dd>
                <dt>آخرین استفاده</dt><dd>{{ $connection->last_used_at ? j_date($connection->last_used_at, 'Y/m/d H:i') : '—' }}</dd>
            </dl>
        </div></div>
        <div class="card"><div class="card-h"><b>عملیات امنیتی</b></div><div class="card-b form-grid">
            @can('ai.connection.manage')
                <form method="POST" action="{{ route('admin.ai.connections.status', $connection) }}">@csrf
                    @if($connection->status === 'active')
                        <input type="hidden" name="status" value="disabled"><button class="btn btn-danger" type="submit">غیرفعال‌سازی (و ابطال همه توکن‌ها)</button>
                    @else
                        <input type="hidden" name="status" value="active"><button class="btn btn-gold" type="submit">{{ $connection->status === 'pending' ? 'تأیید و فعال‌سازی اتصال' : 'فعال‌سازی' }}</button>
                        @if($connection->status === 'pending')<p class="hint">این اتصال با ثبت پویا ساخته شده است. پیش از فعال‌سازی مطمئن شوید Redirect URI متعلق به ChatGPT است.</p>@endif
                    @endif
                </form>
                <form method="POST" action="{{ route('admin.ai.connections.revoke', $connection) }}" data-confirm="همه توکن‌های این اتصال باطل شود؟">@csrf<button class="btn btn-sec" type="submit">ابطال همه توکن‌ها</button></form>
                @if($connection->isConfidential())
                    <form method="POST" action="{{ route('admin.ai.connections.rotate', $connection) }}" data-confirm="Secret جدید ساخته و توکن‌های فعلی باطل می‌شوند. ادامه؟">@csrf<button class="btn btn-sec" type="submit">چرخش Client Secret</button></form>
                @endif
                <form method="POST" action="{{ route('admin.ai.connections.destroy', $connection) }}" data-confirm="اتصال حذف شود؟">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">حذف اتصال</button></form>
            @else
                <p class="muted">برای تغییر اتصال مجوز ai.connection.manage لازم است.</p>
            @endcan
        </div></div>
    </div>

    @can('ai.connection.manage')
        <div class="card" style="margin-bottom:20px"><div class="card-h"><b>تنظیمات دسترسی</b></div><div class="card-b">
            <form method="POST" action="{{ route('admin.ai.connections.update', $connection) }}" class="form-grid" style="max-width:820px">
                @csrf @method('PUT')
                @include('admin.ai.connections._fields')
                <div class="form-actions"><button type="submit" class="btn btn-gold">ذخیره</button></div>
            </form>
        </div></div>
    @endcan

    <div class="card" style="margin-bottom:20px">
        <div class="card-h"><b>توکن‌های دسترسی اخیر</b></div>
        <table class="tbl">
            <thead><tr><th>کاربر</th><th>دامنه (scope)</th><th>صدور</th><th>انقضا</th><th>آخرین استفاده</th><th>وضعیت</th></tr></thead>
            <tbody>
            @forelse($tokens as $t)
                <tr><td>{{ $t->user?->fullname }}</td><td dir="ltr">{{ implode(' ', $t->scopes ?? []) }}</td><td>{{ j_date($t->created_at, 'Y/m/d H:i') }}</td><td>{{ j_date($t->expires_at, 'Y/m/d H:i') }}</td><td>{{ $t->last_used_at ? j_date($t->last_used_at, 'Y/m/d H:i') : '—' }}</td>
                    <td>@if($t->revoked_at)<span class="bdg2 dgr">باطل‌شده</span>@elseif($t->expires_at->isPast())<span class="bdg2 gld">منقضی</span>@else<span class="bdg2 ok">فعال</span>@endif</td></tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">توکنی صادر نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-h"><b>آخرین اجراهای ابزار از این اتصال</b></div>
        <table class="tbl">
            <thead><tr><th>زمان</th><th>ابزار</th><th>کاربر</th><th>وضعیت</th><th>مدت</th><th>کد پیگیری</th></tr></thead>
            <tbody>
            @forelse($executions as $e)
                <tr><td>{{ j_date($e->created_at, 'Y/m/d H:i') }}</td><td><code class="act" dir="ltr">{{ $e->tool_name }}</code></td><td>{{ $e->user?->fullname }}</td><td>@include('admin.ai._status', ['s' => $e->status])</td><td>{{ to_fa($e->duration_ms) }}ms</td><td dir="ltr">{{ $e->trace_id }}</td></tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">هنوز ابزاری از این اتصال اجرا نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
