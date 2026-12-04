@extends('layouts.admin')
@section('title', 'پورسانت‌ها')

@section('content')
    <div class="page-h">
        <div><h1>محاسبات پورسانت</h1>
            <p>مولد: تأیید پرداخت واقعی · دوره نگه‌داشت {{ to_fa(setting('commission_hold_days', 14)) }} روز · قواعد نسخه‌دار</p>
        </div>
        @can('commission.calculation.approve')
            <form method="POST" action="{{ route('admin.commissions.approveAll') }}" class="confirm-form" data-confirm="تأیید مالی همه پورسانت‌های «تأییدشده» و واریز به کیف پول‌ها؟">
                @csrf
                <button type="submit" class="btn btn-gold">تأیید گروهی ({{ to_fa($counts[\App\Enums\CommissionStatus::Approved->value] ?? 0) }} ردیف)</button>
            </form>
        @endcan
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-b">
            <div class="funnel">
                <a href="{{ route('admin.commissions.index') }}" class="funnel-chip {{ ! $filters['status'] ? 'on' : '' }}">
                    <span class="bdg2 gld">همه</span><b>{{ to_fa(array_sum($counts->all())) }}</b>
                </a>
                @foreach($statuses as $st)
                    <a href="{{ route('admin.commissions.index', ['status' => $st->value]) }}"
                       class="funnel-chip {{ $filters['status'] === $st->value ? 'on' : '' }}">
                        <span class="bdg2 {{ $st->color() }}">{{ $st->label() }}</span>
                        <b>{{ to_fa($counts[$st->value] ?? 0) }}</b>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد پورسانت، بازاریاب…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>بازاریاب</th><th>سفارش</th><th>سطح</th><th>مبنا</th><th>نرخ</th><th>مبلغ</th><th>وضعیت</th><th>نگه‌داشت تا</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($commissions as $c)
                <tr>
                    <td><a href="{{ route('admin.commissions.show', $c) }}"><code class="act">{{ $c->code }}</code></a></td>
                    <td>{{ $c->marketer->user->fullname }}<small class="muted block" dir="ltr">{{ $c->marketer->code }}</small></td>
                    <td>{{ $c->order->code }}</td>
                    <td>{{ $c->level === 0 ? 'مستقیم' : 'سطح '.to_fa($c->level) }}</td>
                    <td>{{ money_fa($c->base_amount, false) }}</td>
                    <td>{{ to_fa(str_replace('.', '٫', rtrim(rtrim((string) $c->rate, '0'), '.'))) }}٪</td>
                    <td><b>{{ money_fa($c->amount, false) }}</b></td>
                    <td><span class="bdg2 {{ $c->status->color() }}">{{ $c->status->label() }}</span></td>
                    <td>{{ $c->hold_until ? j_date($c->hold_until) : '—' }}</td>
                    <td class="td-act">
                        @if($c->status === \App\Enums\CommissionStatus::Approved)
                            @can('commission.calculation.approve')
                                <form method="POST" action="{{ route('admin.commissions.approve', $c) }}" class="confirm-form" data-confirm="تأیید و واریز {{ money_fa($c->amount) }} به کیف پول بازاریاب؟">
                                    @csrf
                                    <button type="submit" class="btn btn-sec" style="font-size:11px;padding:5px 12px">تأیید و واریز</button>
                                </form>
                            @endcan
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="muted" style="text-align:center;padding:24px">پورسانتی محاسبه نشده است — با تأیید پرداخت‌های سفارش‌های انتساب‌دار محاسبه می‌شود.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $commissions->links() }}
@endsection
