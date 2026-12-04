@extends('layouts.admin')
@section('title', 'پورسانت '.$commission->code)

@section('content')
    <div class="page-h">
        <div><h1>پورسانت <code class="act">{{ $commission->code }}</code></h1>
            <p>بازاریاب: <b>{{ $commission->marketer->user->fullname }}</b> ({{ $commission->marketer->code }})</p></div>
        <span class="bdg2 {{ $commission->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $commission->status->label() }}</span>
    </div>

    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:16px;align-items:start">
        <div class="card">
            <div class="card-h"><b>مشخصات محاسبه</b></div>
            <div class="card-b" style="font-size:13px;display:flex;flex-direction:column;gap:8px">
                <div>مبلغ پورسانت: <b style="font-size:15px;color:var(--gold-800)">{{ money_fa($commission->amount) }}</b></div>
                <div>مبنای محاسبه (پرداخت تأییدشده): {{ money_fa($commission->base_amount) }}</div>
                <div>نرخ Snapshot: {{ to_fa(str_replace('.', '٫', rtrim(rtrim((string) $commission->rate, '0'), '.'))) }}٪</div>
                <div>سطح: {{ $commission->level === 0 ? 'فروش مستقیم (سطح ۰)' : 'چندسطحی — سطح '.to_fa($commission->level) }}</div>
                <div>قاعده اعمال‌شده: {{ $commission->rule->title }} — <a href="#">نسخه {{ to_fa($commission->rule->id) }}</a></div>
                <div>سفارش: <a href="{{ route('admin.orders.show', $commission->order_id) }}"><code class="act">{{ $commission->order->code }}</code></a></div>
                <div>پرداخت منبع: {{ $commission->payment->code }}</div>
                <div>مشتری: {{ $commission->customer->display_name }} ({{ $commission->customer->code }})</div>
                <div>دوره نگه‌داشت تا: {{ $commission->hold_until ? j_datetime($commission->hold_until) : '—' }}</div>
                @if($commission->reason)<div class="muted">شرح: {{ $commission->reason }}</div>@endif
                @if($commission->approver)<div class="muted">تأییدکننده مالی: {{ $commission->approver->fullname }}</div>@endif
            </div>
        </div>

        <div class="card">
            <div class="card-h"><b>اقدامات</b></div>
            <div class="card-b">
                @if($commission->status === \App\Enums\CommissionStatus::Approved)
                    @can('commission.calculation.approve')
                        <form method="POST" action="{{ route('admin.commissions.approve', $commission) }}" class="confirm-form" data-confirm="تأیید و واریز به کیف پول؟">
                            @csrf
                            <button type="submit" class="btn btn-gold w-full">تأیید و واریز به کیف پول</button>
                        </form>
                    @endcan
                @else
                    <p class="muted">این رکورد در وضعیت جاری اقدام مالی ندارد.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
