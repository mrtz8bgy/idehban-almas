@extends('layouts.admin')
@section('title', 'کیف پول من')

@section('content')
    <div class="page-h">
        <div><h1>کیف پول من</h1><p>دفتر تراکنش تغییرناپذیر است؛ اصلاحات فقط با برگشت/اصلاحیه ثبت می‌شود</p></div>
        <a href="{{ route('admin.withdrawals.index') }}" class="btn btn-gold">درخواست برداشت</a>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="ic"><x-icon name="wallet"/></div><h3>مانده فعلی</h3><div class="v">{{ money_fa($wallet->balance, false) }}<small class="muted" style="font-size:11px"> تومان</small></div></div>
    </div>

    <div class="card">
        <div class="card-h"><b>دفتر تراکنش‌ها</b></div>
        <table class="tbl">
            <thead><tr><th>کد</th><th>نوع</th><th>مبلغ</th><th>مانده پس از تراکنش</th><th>شرح</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($transactions as $t)
                <tr>
                    <td><code class="act">{{ $t->code }}</code></td>
                    <td>
                        <span class="bdg2 {{ $t->direction === 'credit' ? 'ok' : 'dgr' }}">
                            {{ ['commission_credit' => 'واریز پورسانت', 'withdrawal_hold' => 'برداشت/مسدودی', 'reversal' => 'برگشت', 'adjustment' => 'اصلاحیه'][$t->type] ?? $t->type }}
                        </span>
                    </td>
                    <td><b>{{ ($t->direction === 'credit' ? '+' : '−').money_fa($t->amount, false) }}</b></td>
                    <td>{{ money_fa($t->balance_after, false) }}</td>
                    <td>{{ $t->description }}</td>
                    <td>{{ j_datetime($t->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:24px">تراکنشی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links() }}
@endsection
