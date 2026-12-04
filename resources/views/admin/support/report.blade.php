@extends('layouts.admin')
@section('title', 'گزارش عملکرد پشتیبانی')

@section('content')
    <div class="page-h"><div><h1>گزارش عملکرد پشتیبانی</h1><p>میانگین‌ها از داده واقعی تیکت‌های سامانه</p></div></div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="clock"/></div><h3>میانگین اولین پاسخ</h3><div class="v">{{ to_fa($avgResponse) }}<small class="muted" style="font-size:11px"> دقیقه</small></div></div>
        <div class="kpi"><div class="ic"><x-icon name="check"/></div><h3>میانگین زمان حل</h3><div class="v">{{ to_fa($avgResolve) }}<small class="muted" style="font-size:11px"> دقیقه</small></div></div>
        <div class="kpi"><div class="ic"><x-icon name="life"/></div><h3>نرخ رعایت SLA</h3><div class="v">{{ to_fa($complianceRate) }}٪</div></div>
        <div class="kpi"><div class="ic"><x-icon name="star"/></div><h3>میانگین رضایت</h3><div class="v">{{ to_fa(round($satisfactionAvg, 1)) }}<small class="muted" style="font-size:11px"> /۵</small></div></div>
        <div class="kpi"><div class="ic"><x-icon name="chat"/></div><h3>تیکت باز</h3><div class="v">{{ to_fa($openCount) }}<small class="muted" style="font-size:11px"> · {{ to_fa($breachedOpen) }} تأخیردار</small></div></div>
    </div>

    <div class="card">
        <div class="card-h"><b>عملکرد کارشناسان</b></div>
        <table class="tbl">
            <thead><tr><th>کارشناس</th><th>کل تیکت تخصیصی</th><th>حل‌شده</th><th>تأخیردار</th><th>میانگین رضایت</th></tr></thead>
            <tbody>
            @forelse($agents as $a)
                <tr>
                    <td><b>{{ $a->fullname }}</b></td>
                    <td>{{ to_fa($a->total) }}</td>
                    <td>{{ to_fa($a->resolved_count) }}</td>
                    <td>{{ to_fa($a->breached) }}</td>
                    <td>{{ $a->avg_rating > 0 ? to_fa(round($a->avg_rating, 1)).'/۵' : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted" style="text-align:center;padding:24px">کارشناسی یافت نشد.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
