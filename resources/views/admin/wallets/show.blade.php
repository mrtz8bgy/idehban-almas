@extends('layouts.admin')
@section('title', 'کیف پول '.$wallet->user->fullname)

@section('content')
    <div class="page-h">
        <div><h1>کیف پول {{ $wallet->user->fullname }}</h1>
            <p>مانده فعلی: <b style="color:var(--gold-800)">{{ money_fa($wallet->balance) }}</b></p></div>
    </div>

    @can('wallet.adjustment.create')
        <div class="card" style="margin-bottom:16px">
            <div class="card-h"><b>اصلاحیه دستی <span class="muted">(فقط مدیر مالی — با دلیل و ممیزی)</span></b></div>
            <div class="card-b">
                <form method="POST" action="{{ route('admin.wallets.adjust', $wallet) }}" class="filters">
                    @csrf
                    <select name="direction">
                        <option value="credit">واریز (افزایش)</option>
                        <option value="debit">برداشت (کاهش)</option>
                    </select>
                    <input type="text" name="amount" dir="ltr" placeholder="مبلغ (تومان)" required>
                    <input type="text" name="reason" placeholder="دلیل اصلاحیه…" required style="min-width:220px">
                    <button type="submit" class="btn btn-sec">ثبت اصلاحیه</button>
                </form>
                @error('amount')<div class="err" style="padding:0 18px">{{ $message }}</div>@enderror
                @error('reason')<div class="err" style="padding:0 18px">{{ $message }}</div>@enderror
            </div>
        </div>
    @endcan

    <div class="card">
        <div class="card-h"><b>دفتر تراکنش‌ها</b></div>
        <table class="tbl">
            <thead><tr><th>کد</th><th>نوع</th><th>مبلغ</th><th>مانده پس از تراکنش</th><th>شرح</th><th>ثبت‌کننده</th><th>تاریخ</th></tr></thead>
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
                    <td>{{ $t->recorder?->fullname ?? 'سیستم' }}</td>
                    <td>{{ j_datetime($t->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">تراکنشی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links() }}
@endsection
