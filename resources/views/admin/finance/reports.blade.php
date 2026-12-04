@extends('layouts.admin')
@section('title', 'گزارش مالی')

@php
    $maxFlow = max(1, max(array_merge(array_column($monthRows, 'income'), array_column($monthRows, 'expense'))));
@endphp

@section('content')
    <div class="page-h">
        <div><h1>گزارش مالی</h1>
            <p>{{ $jMonth ? 'ماه '.to_fa($jMonth).' سال '.to_fa($jYear).' — بازه '.j_date($from).' تا '.j_date($to) : 'سال مالی '.to_fa($jYear).' — بازه '.j_date($from).' تا '.j_date($to) }}</p></div>
        @can('finance.report.export')
            <a href="{{ route('admin.finance.reports.export', array_merge($jMonth ? ['year' => $jYear, 'month' => $jMonth] : ['year' => $jYear])) }}" class="btn btn-gold"><x-icon name="file"/> خروجی CSV</a>
        @endcan
    </div>

    @if($errors->any())<div class="toast dgr">{{ $errors->first() }}</div>@endif

    <div class="card">
        <form method="GET" class="filters">
            <label>سال شمسی <input type="number" name="year" value="{{ to_fa($jYear) }}" min="1390" max="1450"></label>
            <label>ماه (خالی = کل سال)
                <select name="month">
                    <option value="">کل سال</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($jMonth === $m)>{{ to_fa($m) }}</option>
                    @endfor
                </select>
            </label>
            <button type="submit" class="btn btn-sec">اعمال</button>
        </form>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="chart"/></div><h3>درآمد</h3><div class="v">{{ money_fa($summary['income']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="bank"/></div><h3>هزینه</h3><div class="v">{{ money_fa($summary['expense']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="diamond"/></div><h3>سود (خالص)</h3><div class="v" style="color: {{ $summary['net'] >= 0 ? 'var(--ok,#3dba7c)' : 'var(--danger,#e25843)' }}">{{ money_fa($summary['net']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="list"/></div><h3>تعداد تراکنش</h3><div class="v">{{ to_fa($summary['count']) }}</div></div>
    </div>

    {{-- نمودار سالانه ۱۲ ماه — SVG خالص، بدون کتابخانه --}}
    <div class="card">
        <div class="card-h"><b>جریان مالی ماهانه سال {{ to_fa($jYear) }}</b></div>
        <div style="display:flex;gap:8px;align-items:flex-end;height:180px;padding:8px 0;direction:rtl">
            @foreach($monthRows as $m)
                <div style="flex:1;text-align:center">
                    <div style="display:flex;gap:2px;align-items:flex-end;height:140px;justify-content:center">
                        <div title="درآمد: {{ money_fa($m['income']) }}" style="width:38%;height:{{ max(2, round($m['income'] / $maxFlow * 130)) }}px;background:#2ecc71;border-radius:3px"></div>
                        <div title="هزینه: {{ money_fa($m['expense']) }}" style="width:38%;height:{{ max(2, round($m['expense'] / $maxFlow * 130)) }}px;background:#e74c3c;border-radius:3px"></div>
                    </div>
                    <small class="muted">{{ $m['label'] }}</small>
                </div>
            @endforeach
        </div>
        <div class="muted" style="margin-top:6px">
            <span class="bdg2 ok">درآمد</span> <span class="bdg2 dgr">هزینه</span> — اعداد ریال، نمایش تومان
        </div>
    </div>

    {{-- تفکیک دسته‌ای --}}
    <div class="card">
        <div class="card-h"><b>تفکیک دسته‌ای</b></div>
        <table class="tbl">
            <thead><tr><th>دسته</th><th>نوع</th><th>تعداد</th><th>جمع مبلغ</th></tr></thead>
            <tbody>
            @forelse($summary['byCategory'] as $row)
                <tr>
                    <td>{{ $row['title'] }}</td>
                    <td><span class="bdg2 {{ $row['type'] === 'income' ? 'ok' : 'dgr' }}">{{ $row['type'] === 'income' ? 'درآمد' : 'هزینه' }}</span></td>
                    <td>{{ to_fa($row['count']) }}</td>
                    <td><b>{{ money_fa($row['total']) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted" style="text-align:center;padding:16px">در این بازه تراکنشی وجود ندارد.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- سود تفکیکی قراردادها (docs/05 §۹) --}}
    <div class="card">
        <div class="card-h"><b>سود قراردادها (تفکیکی: قرارداد / وصولی / هزینه / پورسانت)</b></div>
        <table class="tbl">
            <thead><tr><th>قرارداد</th><th>مشتری</th><th>مبلغ قرارداد</th><th>وصولی</th><th>مانده</th><th>هزینه مستقیم</th><th>پورسانت نهایی</th><th>سود نهایی</th></tr></thead>
            <tbody>
            @forelse($contracts as $row)
                @php $p = $row['profit']; $c = $row['contract']; @endphp
                <tr>
                    <td><a href="{{ route('admin.contracts.show', $c) }}"><code class="act">{{ $c->code }}</code></a><br><small class="muted">{{ $c->title }}</small></td>
                    <td>{{ $c->customer?->display_name ?? '—' }}</td>
                    <td>{{ money_fa($p['contract_total']) }}</td>
                    <td>{{ money_fa($p['received']) }}</td>
                    <td>{{ money_fa($p['remaining']) }}</td>
                    <td>{{ money_fa($p['direct_costs']) }}</td>
                    <td>{{ money_fa($p['commissions']) }}</td>
                    <td><b style="color: {{ $p['profit'] >= 0 ? 'var(--ok,#2ecc71)' : '#e74c3c' }}">{{ money_fa($p['profit']) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center;padding:16px">قراردادی در این بازه یافت نشد.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="muted">سود = وصولی − هزینه مستقیم تأییدشده − پورسانت‌های نهایی (docs/05 §۹).</p>
    </div>
@endsection
