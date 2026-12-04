@extends('layouts.admin')
@section('title', 'برداشت '.$withdrawal->code)

@section('content')
    <div class="page-h">
        <div><h1>برداشت <code class="act">{{ $withdrawal->code }}</code></h1>
            <p>درخواست‌دهنده: <b>{{ $withdrawal->user->fullname }}</b> · کیف پول مانده فعلی: {{ money_fa($withdrawal->wallet->balance) }}</p></div>
        <span class="bdg2 {{ $withdrawal->status->color() }}" style="font-size:13px;padding:8px 16px">{{ $withdrawal->status->label() }}</span>
    </div>

    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:16px;align-items:start">
        <div class="card">
            <div class="card-h"><b>مشخصات درخواست</b></div>
            <div class="card-b" style="font-size:13px;display:flex;flex-direction:column;gap:8px">
                <div>مبلغ: <b style="font-size:15px;color:var(--gold-800)">{{ money_fa($withdrawal->amount) }}</b></div>
                <div>اطلاعات بانکی: <span dir="ltr">{{ $withdrawal->bank_info ?? '—' }}</span></div>
                <div>مرجع بانکی: <span dir="ltr">{{ $withdrawal->bank_reference ?? '—' }}</span></div>
                @if($withdrawal->reason)<div class="muted">دلیل رد: {{ $withdrawal->reason }}</div>@endif
                <div>زمان بررسی: {{ $withdrawal->reviewed_at ? j_datetime($withdrawal->reviewed_at) : '—' }} {{ $withdrawal->reviewer?->fullname ? ' توسط '.$withdrawal->reviewer->fullname : '' }}</div>
                <div>زمان تسویه: {{ $withdrawal->paid_at ? j_datetime($withdrawal->paid_at) : '—' }}</div>
                <div>ثبت درخواست: {{ j_datetime($withdrawal->created_at) }}</div>
            </div>
        </div>

        <div class="card">
            <div class="card-h"><b>اقدامات</b></div>
            <div class="card-b" style="display:flex;flex-direction:column;gap:10px">
                @if($withdrawal->status === \App\Enums\WithdrawalStatus::Pending)
                    @can('withdrawal.request.approve')
                        <form method="POST" action="{{ route('admin.withdrawals.approve', $withdrawal) }}" class="confirm-form" data-confirm="تأیید برداشت؛ وجه از کیف پول مسدود می‌شود. ادامه؟">
                            @csrf
                            <button type="submit" class="btn btn-gold w-full">تأیید و مسدودسازی وجه</button>
                        </form>
                    @endcan
                    @can('withdrawal.request.reject')
                        <details>
                            <summary class="btn btn-sec w-full">رد درخواست</summary>
                            <form method="POST" action="{{ route('admin.withdrawals.reject', $withdrawal) }}" class="form-grid" style="margin-top:10px">
                                @csrf
                                <div class="fg"><textarea name="reason" rows="2" placeholder="دلیل رد…" required></textarea></div>
                                <div><button type="submit" class="btn btn-danger">ثبت رد</button></div>
                            </form>
                        </details>
                    @endcan
                    @if($withdrawal->user_id === auth()->id())
                        <form method="POST" action="{{ route('admin.withdrawals.cancel', $withdrawal) }}" class="confirm-form" data-confirm="لغو درخواست خودتان؟">
                            @csrf
                            <button type="submit" class="btn btn-sec w-full">لغو درخواست</button>
                        </form>
                    @endif
                @elseif($withdrawal->status === \App\Enums\WithdrawalStatus::Approved)
                    @can('withdrawal.request.pay')
                        <form method="POST" action="{{ route('admin.withdrawals.processing', $withdrawal) }}">
                            @csrf
                            <button type="submit" class="btn btn-sec w-full">شروع واریز (در حال واریز)</button>
                        </form>
                        <form method="POST" action="{{ route('admin.withdrawals.paid', $withdrawal) }}" class="form-grid">
                            @csrf
                            <div class="fg"><label>شماره پیگیری واریز بانکی</label><input type="text" name="bank_reference" dir="ltr"></div>
                            <div><button type="submit" class="btn btn-gold">ثبت تسویه (پرداخت‌شده)</button></div>
                        </form>
                    @endcan
                @elseif($withdrawal->status === \App\Enums\WithdrawalStatus::Processing)
                    @can('withdrawal.request.pay')
                        <form method="POST" action="{{ route('admin.withdrawals.paid', $withdrawal) }}" class="form-grid">
                            @csrf
                            <div class="fg"><label>شماره پیگیری واریز بانکی</label><input type="text" name="bank_reference" dir="ltr"></div>
                            <div><button type="submit" class="btn btn-gold">ثبت تسویه (پرداخت‌شده)</button></div>
                        </form>
                    @endcan
                @else
                    <p class="muted">این درخواست بسته شده و اقدامی ندارد.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
