@extends('layouts.admin')
@section('title', 'پورسانت‌های من')

@section('content')
    <div class="page-h">
        <div><h1>پورسانت‌های من</h1>
            <p>محاسبه فقط از پرداخت‌های تأییدشده واقعی — دوره نگه‌داشت {{ to_fa(setting('commission_hold_days', 14)) }} روز</p>
        </div>
        <a href="{{ route('admin.my-wallet.index') }}" class="btn btn-gold">کیف پول من</a>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="clock"/></div><h3>معلق (در نگه‌داشت)</h3><div class="v">{{ money_fa($totals['pending'], false) }}<small class="muted" style="font-size:11px"> تومان</small></div></div>
        <div class="kpi"><div class="ic"><x-icon name="check"/></div><h3>تأییدشده</h3><div class="v">{{ money_fa($totals['approved'], false) }}<small class="muted" style="font-size:11px"> تومان</small></div></div>
        <div class="kpi"><div class="ic"><x-icon name="wallet"/></div><h3>قابل پرداخت</h3><div class="v">{{ money_fa($totals['payable'], false) }}<small class="muted" style="font-size:11px"> تومان</small></div></div>
        <div class="kpi"><div class="ic"><x-icon name="diamond"/></div><h3>پرداخت‌شده</h3><div class="v">{{ money_fa($totals['paid'], false) }}<small class="muted" style="font-size:11px"> تومان</small></div></div>
    </div>

    @if($chart->sum(fn ($c) => $c['value']) > 0)
        <div class="card" style="margin-bottom:20px">
            <div class="card-h"><b>روند پورسانت‌های واریزی — ۶ ماه اخیر (تومان)</b></div>
            <div class="card-b">
                <x-chart-bars :data="$chart->all()" legend="مبلغ پورسانت قابل‌پرداخت/پرداخت‌شده در ماه"/>
            </div>
        </div>
    @endif

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" placeholder="جست‌وجو…" style="display:none">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach(\App\Enums\CommissionStatus::cases() as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>سفارش</th><th>مشتری</th><th>سطح</th><th>مبنا</th><th>نرخ</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($commissions as $c)
                <tr>
                    <td><code class="act">{{ $c->code }}</code></td>
                    <td>{{ $c->order->code }}</td>
                    <td>{{ $c->customer->display_name }}</td>
                    <td>{{ $c->level === 0 ? 'مستقیم' : 'سطح '.to_fa($c->level) }}</td>
                    <td>{{ money_fa($c->base_amount, false) }}</td>
                    <td>{{ to_fa(str_replace('.', '٫', rtrim(rtrim((string) $c->rate, '0'), '.'))) }}٪</td>
                    <td><b>{{ money_fa($c->amount, false) }}</b></td>
                    <td><span class="bdg2 {{ $c->status->color() }}">{{ $c->status->label() }}</span></td>
                    <td>{{ j_date($c->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center;padding:24px">پورسانتی در محدوده شما محاسبه نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $commissions->links() }}
@endsection
