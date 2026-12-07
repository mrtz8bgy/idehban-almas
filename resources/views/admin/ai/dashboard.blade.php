@extends('layouts.admin')
@section('title', 'مدیریت هوش مصنوعی')

@section('content')
    <div class="page-h">
        <div><h1>مدیریت هوش مصنوعی</h1><p>وضعیت اتصال ChatGPT (MCP)، دستیار مدیریتی، چت‌بات مشتریان و مصرف — همه اعداد از داده واقعی سامانه</p></div>
    </div>
    @include('admin.ai._nav')

    @if($urlChanged)
        <div class="toast dgr static"><x-icon name="alert"/><span>آدرس MCP تغییر کرده است: قبلاً <code dir="ltr">{{ $urlChanged }}</code> و اکنون <code dir="ltr">{{ $mcpUrl }}</code>. اتصال‌های ChatGPT باید با آدرس جدید به‌روزرسانی شوند.
            @can('ai.connection.manage')<a href="{{ route('admin.ai.connections.index') }}">بررسی ›</a>@endcan</span></div>
    @endif
    @unless($status['enabled'])
        <div class="toast dgr static"><x-icon name="alert"/><span>زیرساخت هوش مصنوعی در فایل تنظیمات سرور غیرفعال است (AI_ENABLED=false).</span></div>
    @endunless

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="network"/></div><h3>اتصال‌های فعال ChatGPT/MCP</h3><div class="v">{{ to_fa($connections['active']) }}</div>@if($connections['pending'])<p class="muted">{{ to_fa($connections['pending']) }} اتصال در انتظار فعال‌سازی</p>@endif</div>
        <div class="kpi"><div class="ic"><x-icon name="box"/></div><h3>ابزارهای فعال</h3><div class="v">{{ to_fa($tools['enabled']) }} / {{ to_fa($tools['total']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="chart"/></div><h3>اجرای ابزار (۲۴ ساعت)</h3><div class="v">{{ to_fa($exec24['total']) }}</div>@if($exec24['errors'])<p class="muted">{{ to_fa($exec24['errors']) }} خطا / رد دسترسی</p>@endif</div>
        <div class="kpi"><div class="ic"><x-icon name="shield"/></div><h3>درخواست‌های تأیید باز</h3><div class="v">{{ to_fa($approvals) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="chat"/></div><h3>گفتگوهای چت‌بات امروز</h3><div class="v">{{ to_fa($chatbot['sessions_today']) }}</div><p class="muted">{{ to_fa($chatbot['leads_month']) }} سرنخ از چت‌بات در این ماه</p></div>
        <div class="kpi"><div class="ic"><x-icon name="wallet"/></div><h3>هزینه برآوردی ماه</h3><div class="v"><span dir="ltr">{{ number_format($usage['cost'], 2) }} {{ $usage['currency'] }}</span></div>
            <p class="muted">@if($usage['budget']) سقف: {{ number_format($usage['budget'], 2) }} {{ $usage['currency'] }} @else بدون سقف ماهانه @endif @if($usage['unrated']) — {{ to_fa($usage['unrated']) }} درخواست بدون نرخ ثبت‌شده @endif</p></div>
    </div>

    <div class="grid2">
        <div class="card">
            <div class="card-h"><b>مصرف توکن — ۱۴ روز اخیر</b>@can('ai.usage.view')<a href="{{ route('admin.ai.usage.index') }}">جزئیات مصرف ›</a>@endcan</div>
            <div class="card-b"><x-chart-bars :data="$chart" legend="مجموع توکن ورودی و خروجی در روز"/></div>
        </div>
        <div class="card">
            <div class="card-h"><b>وضعیت سرویس‌ها</b></div>
            <div class="card-b">
                <dl class="ai-kv">
                    <dt>زیرساخت AI</dt><dd>@include('admin.ai._status', ['s' => $status['enabled'] ? 'active' : 'disabled'])</dd>
                    <dt>سرور MCP</dt><dd>@include('admin.ai._status', ['s' => $status['mcp'] ? 'active' : 'disabled'])</dd>
                    <dt>اتصال OAuth (ChatGPT)</dt><dd>@include('admin.ai._status', ['s' => $status['connector'] ? 'active' : 'disabled'])</dd>
                    <dt>دستیار مدیریتی</dt><dd>@include('admin.ai._status', ['s' => $status['assistant'] ? 'active' : 'disabled'])</dd>
                    <dt>چت‌بات مشتریان</dt><dd>@include('admin.ai._status', ['s' => $status['chatbot'] ? 'active' : 'disabled'])</dd>
                    <dt>Provider پیش‌فرض</dt><dd>@if($provider){{ $provider->name }} @if($provider->last_test_status) @include('admin.ai._status', ['s' => $provider->last_test_status]) @endif @else <span class="muted">تعریف نشده</span>@endif</dd>
                    <dt>پایگاه دانش</dt><dd>{{ to_fa($knowledge['ready']) }} سند آماده @if($knowledge['failed'])<span class="bdg2 dgr">{{ to_fa($knowledge['failed']) }} ناموفق</span>@endif</dd>
                    <dt>درخواست‌های ماه</dt><dd>{{ to_fa($usage['requests']) }} ({{ to_fa($usage['errors']) }} خطا) — {{ to_fa(number_format($usage['tokens'])) }} توکن</dd>
                    @if($mcpUrl)<dt>آدرس MCP</dt><dd><code class="act" dir="ltr">{{ $mcpUrl }}</code></dd>@endif
                </dl>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-h"><b>آخرین خطاها و رد دسترسی‌ها</b>@can('ai.tool.view')<a href="{{ route('admin.ai.tools.index', ['status' => 'error']) }}">همه ›</a>@endcan</div>
        <table class="tbl">
            <thead><tr><th>زمان</th><th>ابزار</th><th>کانال</th><th>وضعیت</th><th>کد پیگیری</th><th>پیام</th></tr></thead>
            <tbody>
            @forelse($recentErrors as $e)
                <tr><td>{{ j_date($e->created_at, 'Y/m/d H:i') }}</td><td><code class="act" dir="ltr">{{ $e->tool_name }}</code></td><td>{{ $e->channel }}</td><td>@include('admin.ai._status', ['s' => $e->status])</td><td dir="ltr">{{ $e->trace_id }}</td><td class="muted">{{ Str::limit($e->error_message, 80) }}</td></tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">خطایی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
