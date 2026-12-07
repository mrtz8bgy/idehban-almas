@extends('layouts.admin')
@section('title', 'ابزارهای MCP')

@section('content')
    <div class="page-h"><div><h1>ابزارهای MCP</h1><p>ابزارهایی که ChatGPT و دستیار مدیریتی می‌توانند — فقط با مجوزهای خود کاربر — اجرا کنند</p></div></div>
    @include('admin.ai._nav')

    <div class="card" style="margin-bottom:20px">
        <form method="GET" class="filters">
            <select name="group" onchange="this.form.submit()">
                <option value="">همه گروه‌ها</option>
                @foreach($groups as $k => $g)<option value="{{ $k }}" @selected(request('group') === $k)>{{ $g }}</option>@endforeach
            </select>
        </form>
        <table class="tbl">
            <thead><tr><th>ابزار</th><th>گروه</th><th>نوع</th><th>مجوز لازم</th><th>تأیید</th><th>اجرا (۳۰ روز)</th><th>آخرین اجرا</th><th>وضعیت</th><th class="th-act"></th></tr></thead>
            <tbody>
            @foreach($tools as $row)
                @php $t = $row['def']; @endphp
                <tr>
                    <td><b>{{ $t->title }}</b><small class="muted block" dir="ltr" style="text-align:right">{{ $t->name }}</small></td>
                    <td>{{ $groups[$t->group] ?? $t->group }}</td>
                    <td>@if($t->readOnly)<span class="bdg2 ok">خواندنی</span>@elseif($t->sensitive)<span class="bdg2 dgr">حساس</span>@else<span class="bdg2 warn">نوشتن</span>@endif</td>
                    <td @if($t->permissions()) dir="ltr" style="text-align:right" @endif><small>{{ implode(', ', $t->permissions()) ?: 'فقط دسترسی کانال' }}</small></td>
                    <td>{{ $row['approval'] ? 'الزامی' : '—' }}</td>
                    <td>@if($row['stats']){{ to_fa($row['stats']->total) }} <small class="muted">({{ to_fa($row['stats']->ok) }} موفق)</small>@else — @endif</td>
                    <td>{{ $row['last'] ? j_date($row['last'], 'Y/m/d H:i') : '—' }}</td>
                    <td>@include('admin.ai._status', ['s' => $row['enabled'] ? 'active' : 'disabled'])</td>
                    <td class="td-act"><a href="{{ route('admin.ai.tools.show', $t->name) }}" class="ict" title="جزئیات"><x-icon name="eye"/></a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <details class="perm-group" style="margin-bottom:20px">
        <summary>ابزارهای درخواستی که پیاده‌سازی نشده‌اند ({{ to_fa(count($notImplemented)) }})</summary>
        <table class="tbl"><tbody>
            @foreach($notImplemented as $name => $why)<tr><td dir="ltr" style="text-align:right"><code class="act">{{ $name }}</code></td><td class="muted">{{ $why }}</td></tr>@endforeach
        </tbody></table>
    </details>

    <div class="card">
        <div class="card-h"><b>گزارش اجرای ابزارها</b></div>
        <form method="GET" class="filters">
            <input type="hidden" name="group" value="{{ request('group') }}">
            <select name="status" onchange="this.form.submit()">
                <option value="">همه وضعیت‌ها</option>
                @foreach(['success' => 'موفق', 'error' => 'خطا', 'denied' => 'رد دسترسی', 'validation_error' => 'ورودی نامعتبر', 'pending_approval' => 'در انتظار تأیید', 'not_found' => 'یافت نشد', 'rate_limited' => 'محدودیت نرخ'] as $k => $l)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </form>
        <table class="tbl">
            <thead><tr><th>زمان</th><th>ابزار</th><th>کانال</th><th>کاربر</th><th>اتصال</th><th>وضعیت</th><th>مدت</th><th>کد پیگیری</th><th>خطا</th></tr></thead>
            <tbody>
            @forelse($executions as $e)
                <tr><td>{{ j_date($e->created_at, 'Y/m/d H:i') }}</td><td><code class="act" dir="ltr">{{ $e->tool_name }}</code></td><td>{{ $e->channel }}</td><td>{{ $e->user?->fullname ?? '—' }}</td><td>{{ $e->connection?->name ?? '—' }}</td><td>@include('admin.ai._status', ['s' => $e->status])</td><td>{{ to_fa($e->duration_ms) }}ms</td><td dir="ltr">{{ $e->trace_id }}</td><td class="muted">{{ Str::limit($e->error_message, 60) }}</td></tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center;padding:20px">اجرایی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $executions->links() }}
@endsection
