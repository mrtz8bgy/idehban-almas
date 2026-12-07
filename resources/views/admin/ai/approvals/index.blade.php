@extends('layouts.admin')
@section('title', 'درخواست‌های تأیید')

@section('content')
    <div class="page-h"><div><h1>درخواست‌های تأیید عملیات حساس</h1><p>عملیاتی که هوش مصنوعی پیشنهاد داده و تا تأیید صریح انسانی اجرا نمی‌شود (اعتبار هر درخواست ۲۴ ساعت)</p></div></div>
    @include('admin.ai._nav')

    <div class="card">
        <div class="filters">
            @foreach(['pending' => 'در انتظار', 'executed' => 'اجراشده', 'failed' => 'ناموفق', 'rejected' => 'ردشده', 'expired' => 'منقضی', 'all' => 'همه'] as $k => $l)
                <a href="{{ route('admin.ai.approvals.index', ['status' => $k]) }}" class="btn {{ $status === $k ? 'btn-gold' : 'btn-sec' }}">{{ $l }} @if($k !== 'all' && ($counts[$k] ?? 0))({{ to_fa($counts[$k]) }})@endif</a>
            @endforeach
        </div>
        <table class="tbl">
            <thead><tr><th>کد</th><th>عملیات</th><th>خلاصه</th><th>درخواست‌کننده</th><th>کانال</th><th>زمان</th><th>وضعیت</th><th class="th-act"></th></tr></thead>
            <tbody>
            @forelse($items as $a)
                <tr>
                    <td><code class="act" dir="ltr">{{ $a->code }}</code></td>
                    <td dir="ltr" style="text-align:right">{{ $a->tool_name }}</td>
                    <td>{{ Str::limit($a->summary, 80) }}</td>
                    <td>{{ $a->requester?->fullname }}@if($a->connection)<small class="muted block">{{ $a->connection->name }}</small>@endif</td>
                    <td>{{ $a->channel }}</td>
                    <td>{{ j_date($a->created_at, 'Y/m/d H:i') }}</td>
                    <td>@include('admin.ai._status', ['s' => $a->status])</td>
                    <td class="td-act"><a href="{{ route('admin.ai.approvals.show', $a) }}" class="ict" title="بررسی"><x-icon name="eye"/></a></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty"><x-icon name="shield"/><p>درخواستی در این وضعیت وجود ندارد.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
@endsection
