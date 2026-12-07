@extends('layouts.admin')
@section('title', 'اتصال‌ها و توکن‌ها')

@section('content')
    <div class="page-h">
        <div><h1>اتصال‌ها و توکن‌ها</h1><p>هر اتصال یک کلاینت OAuth 2.1 (مثلاً ChatGPT) است با سطح دسترسی، ابزارهای مجاز و توکن‌های قابل ابطال</p></div>
        @can('ai.connection.manage')<a href="{{ route('admin.ai.connections.create') }}" class="btn btn-gold"><x-icon name="plus"/> اتصال جدید</a>@endcan
    </div>
    @include('admin.ai._nav')

    @if($urlChanged)
        <div class="toast dgr static"><x-icon name="alert"/><span>
            آدرس MCP از <code dir="ltr">{{ $urlChanged }}</code> به <code dir="ltr">{{ $mcpUrl }}</code> تغییر کرده است (تغییر دامنه یا مسیر نصب). توکن‌های قبلی برای آدرس قدیم صادر شده‌اند و ChatGPT باید با آدرس جدید دوباره متصل شود.
            @can('ai.connection.manage')
                <form method="POST" action="{{ route('admin.ai.connections.ack-url') }}" style="display:inline">@csrf<button class="btn btn-sec" type="submit">آدرس جدید را تأیید کردم</button></form>
            @endcan
        </span></div>
    @elseif($firstRun)
        <div class="toast ok static"><x-icon name="check"/><span>آدرس فعلی MCP هنوز به‌عنوان مرجع ثبت نشده است. با ثبت آن، اگر دامنه یا مسیر نصب تغییر کند هشدار می‌گیرید.
            @can('ai.connection.manage')<form method="POST" action="{{ route('admin.ai.connections.ack-url') }}" style="display:inline">@csrf<button class="btn btn-sec" type="submit">ثبت آدرس فعلی</button></form>@endcan
        </span></div>
    @endif

    <div class="card" style="margin-bottom:20px">
        <div class="card-h"><b>آدرس‌های اتصال (به‌صورت پویا از دامنه و مسیر فعلی ساخته می‌شوند)</b></div>
        <div class="card-b">
            @if($mcpUrl)
                @foreach(['mcp' => 'آدرس سرور MCP (در ChatGPT وارد کنید)', 'resource' => 'متادیتای منبع محافظت‌شده', 'metadata' => 'متادیتای سرور مجوز OAuth', 'authorize' => 'Authorization endpoint', 'token' => 'Token endpoint'] as $k => $label)
                    @if(! empty($urls[$k]))
                        <div class="ai-url"><span class="muted" style="min-width:230px">{{ $label }}</span><code class="act">{{ $urls[$k] }}</code></div>
                    @endif
                @endforeach
                <p class="hint">ChatGPT باید از اینترنت به این آدرس با HTTPS دسترسی داشته باشد. پشت پروکسی، متغیرهای TRUSTED_PROXIES و APP_URL را درست تنظیم کنید (راهنما: docs/22-ai-chatgpt-connection-guide.md).</p>
            @else
                <p class="muted">سرور MCP غیرفعال است (AI_MCP_ENABLED=false).</p>
            @endif
        </div>
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>نام</th><th>Client ID</th><th>نوع ثبت</th><th>دسترسی</th><th>ابزارها</th><th>توکن فعال</th><th>آخرین استفاده</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($connections as $c)
                <tr>
                    <td><b>{{ $c->name }}</b>@if($c->allowedUser)<small class="muted block">فقط: {{ $c->allowedUser->fullname }}</small>@endif</td>
                    <td><code class="act" dir="ltr">{{ Str::limit($c->client_id, 22) }}</code></td>
                    <td>{{ $c->registration_type === 'dynamic' ? 'ثبت پویا (DCR)' : 'دستی' }}</td>
                    <td>{!! $c->access_level === 'read_write' ? '<span class="bdg2 warn">خواندن و نوشتن</span>' : '<span class="bdg2 ok">فقط خواندن</span>' !!}</td>
                    <td>{{ $c->allowed_tools === null ? 'همه ابزارهای مجاز' : to_fa(count($c->allowed_tools)).' ابزار' }}</td>
                    <td>{{ to_fa($c->active_tokens) }}</td>
                    <td>{{ $c->last_used_at ? j_date($c->last_used_at, 'Y/m/d H:i') : '—' }}</td>
                    <td>@include('admin.ai._status', ['s' => $c->status]) @if($c->expires_at && $c->expires_at->isPast())<span class="bdg2 gld">منقضی</span>@endif</td>
                    <td class="td-act"><div class="acts"><a href="{{ route('admin.ai.connections.show', $c) }}" class="ict" title="جزئیات"><x-icon name="eye"/></a></div></td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty"><x-icon name="network"/><p>هنوز اتصالی ثبت نشده است. یک اتصال دستی بسازید یا ChatGPT را با ثبت پویا متصل کنید؛ اتصال پویا تا تأیید مدیر در وضعیت «در انتظار» می‌ماند.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $connections->links() }}
@endsection
