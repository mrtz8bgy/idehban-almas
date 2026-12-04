@extends('layouts.admin')
@section('title', 'ممیزی')

@section('content')
    <div class="page-h">
        <div><h1>ممیزی سامانه (Audit Log)</h1><p>تاریخچه کامل تغییرات حساس</p></div>
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <select name="module">
                <option value="">همه ماژول‌ها</option>
                @foreach($modules as $m)
                    <option value="{{ $m }}" @selected($filters['module'] === $m)>{{ $m }}</option>
                @endforeach
            </select>
            <input type="text" name="action" value="{{ $filters['action'] }}" placeholder="عملیات — مثل user.roles_changed">
            <select name="user_id">
                <option value="">همه کاربران</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string) $filters['user_id'] === (string) $u->id)>{{ $u->fullname }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $filters['from'] }}" title="از تاریخ">
            <input type="date" name="to" value="{{ $filters['to'] }}" title="تا تاریخ">
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>زمان</th><th>کاربر</th><th>عملیات</th><th>ماژول</th><th>جزئیات تغییر</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ j_datetime($log->created_at) }}</td>
                    <td>{{ $log->user?->fullname ?? 'سیستم' }}</td>
                    <td><code class="act">{{ $log->action }}</code></td>
                    <td>{{ $log->module }}</td>
                    <td>
                        @if($log->old_values || $log->new_values)
                            <details class="audit-details">
                                <summary>نمایش تغییرات</summary>
                                <div class="audit-json">
                                    @if($log->old_values)
                                        <div><b>قبل:</b><pre>{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></div>
                                    @endif
                                    @if($log->new_values)
                                        <div><b>بعد:</b><pre>{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></div>
                                    @endif
                                </div>
                            </details>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty"><x-icon name="list"/><p>رکورد ممیزی یافت نشد.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $logs->links('vendor.pagination.default') }}
    </div>
@endsection
