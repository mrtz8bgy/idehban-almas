@extends('layouts.portal')
@section('title', 'داشبورد من')

@section('content')
    <div class="page-h">
        <div><h1>سلام، {{ $customer->display_name }} 👋</h1>
            <p>کد پرونده شما: {{ $customer->code }} · آخرین بروزرسانی: {{ j_date(now()) }}</p></div>
        <a href="{{ route('portal.tickets.create') }}" class="btn btn-gold"><x-icon name="plus"/> ثبت تیکت جدید</a>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="cart"/></div><h3>سفارش‌های فعال</h3><div class="v">{{ to_fa($stats['activeOrders']) }}<small class="muted" style="font-size:11px"> از {{ to_fa($stats['orders']) }}</small></div></div>
        <div class="kpi"><div class="ic"><x-icon name="briefcase"/></div><h3>قراردادها</h3><div class="v">{{ to_fa($stats['contracts']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="wallet"/></div><h3>مجموع پرداخت تأییدشده</h3><div class="v small">{{ money_fa($stats['paidTotal']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="chat"/></div><h3>تیکت باز</h3><div class="v">{{ to_fa($stats['openTickets']) }}</div></div>
        <div class="kpi"><div class="ic"><x-icon name="target"/></div><h3>نیازمندی در جریان</h3><div class="v">{{ to_fa($stats['requirements']) }}</div></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start">
        <div class="card">
            <div class="card-h"><b>آخرین سفارش‌ها</b><a href="{{ route('portal.orders') }}" class="muted">همه</a></div>
            <div class="card-b">
                <table class="tbl">
                    <thead><tr><th>کد</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
                    <tbody>
                    @forelse($orders as $o)
                        <tr>
                            <td><code class="act">{{ $o->code }}</code></td>
                            <td>{{ money_fa($o->final_amount, false) }}</td>
                            <td><span class="bdg2 {{ $o->status->color() }}">{{ $o->status->label() }}</span></td>
                            <td>{{ j_date($o->created_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted" style="text-align:center;padding:16px">سفارشی ثبت نشده است.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-h"><b>تیکت‌های اخیر</b><a href="{{ route('portal.tickets.index') }}" class="muted">همه</a></div>
            <div class="card-b">
                <table class="tbl">
                    <thead><tr><th>کد</th><th>موضوع</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    @forelse($tickets as $t)
                        <tr>
                            <td><a href="{{ route('portal.tickets.show', $t) }}"><code class="act">{{ $t->code }}</code></a></td>
                            <td>{{ $t->subject }}</td>
                            <td><span class="bdg2 {{ $t->status->color() }}">{{ $t->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted" style="text-align:center;padding:16px">تیکتی ثبت نشده است.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($requirements->isNotEmpty())
        <div class="card" style="margin-top:16px">
            <div class="card-h"><b>نیازمندی‌های من</b><a href="{{ route('portal.requirements.index') }}" class="muted">همه</a></div>
            <div class="card-b">
                <table class="tbl">
                    <thead><tr><th>کد</th><th>عنوان</th><th>برآورد</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    @foreach($requirements as $r)
                        <tr>
                            <td><a href="{{ route('portal.requirements.show', $r) }}"><code class="act">{{ $r->code }}</code></a></td>
                            <td>{{ $r->title }}</td>
                            <td>{{ $r->estimate_amount ? money_fa($r->estimate_amount, false).' تومان' : '—' }}</td>
                            <td><span class="bdg2 {{ $r->status->color() }}">{{ $r->status->label() }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
