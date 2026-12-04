@extends('layouts.admin')
@section('title', 'برداشت‌ها')

@section('content')
    <div class="page-h">
        <div><h1>درخواست‌های برداشت</h1>
            <p>تسویه بانکی دستی توسط مدیر مالی — بدون درگاه شبیه‌سازی‌شده</p></div>
        @can('withdrawal.request.create')
            <button type="button" class="btn btn-gold" onclick="document.getElementById('wd-modal').classList.add('open')"><x-icon name="plus"/> درخواست برداشت جدید</button>
        @endcan
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-b">
            <div class="funnel">
                <a href="{{ route('admin.withdrawals.index') }}" class="funnel-chip {{ ! $filters['status'] ? 'on' : '' }}">
                    <span class="bdg2 gld">همه</span><b>{{ to_fa(array_sum($counts->all())) }}</b>
                </a>
                @foreach($statuses as $st)
                    <a href="{{ route('admin.withdrawals.index', ['status' => $st->value]) }}"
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
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد برداشت، نام…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>درخواست‌دهنده</th><th>مبلغ</th><th>وضعیت</th><th>مرجع بانکی</th><th>بررسی</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($withdrawals as $w)
                <tr>
                    <td><a href="{{ route('admin.withdrawals.show', $w) }}"><code class="act">{{ $w->code }}</code></a></td>
                    <td>{{ $w->user->fullname }}</td>
                    <td><b>{{ money_fa($w->amount) }}</b></td>
                    <td><span class="bdg2 {{ $w->status->color() }}">{{ $w->status->label() }}</span></td>
                    <td dir="ltr">{{ $w->bank_reference ?? '—' }}</td>
                    <td>{{ $w->reviewed_at ? j_datetime($w->reviewed_at) : '—' }}</td>
                    <td class="td-act"><a href="{{ route('admin.withdrawals.show', $w) }}" class="ict" title="جزئیات"><x-icon name="eye"/></a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">درخواست برداشتی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $withdrawals->links() }}

    {{-- فرم درخواست برداشت (بازاریاب) --}}
    @can('withdrawal.request.create')
        <div class="modal" id="wd-modal">
            <div class="modal-box">
                <div class="modal-h"><b>درخواست برداشت جدید</b><button type="button" class="toast-x" onclick="document.getElementById('wd-modal').classList.remove('open')"><x-icon name="x"/></button></div>
                @php $myWallet = app(\App\Services\Sales\WalletService::class)->ensureWallet(auth()->user()); @endphp
                <p class="muted">مانده کیف پول شما: <b>{{ money_fa($myWallet->balance) }}</b> — حداقل برداشت: {{ money_fa(setting('withdrawal_min_amount', 10000000)) }}</p>
                <form method="POST" action="{{ route('admin.withdrawals.store') }}" class="form-grid" style="margin-top:10px">
                    @csrf
                    <div class="fg">
                        <label>مبلغ برداشت (تومان) <span class="req">*</span></label>
                        <input type="text" name="amount" dir="ltr" inputmode="numeric" required>
                        @error('amount')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="fg">
                        <label>شماره شبا / حساب <small>(خالی = اطلاعات پروفایل بازاریاب)</small></label>
                        <input type="text" name="bank_info" dir="ltr">
                    </div>
                    <div><button type="submit" class="btn btn-gold">ثبت درخواست</button></div>
                </form>
            </div>
        </div>
    @endcan
@endsection
