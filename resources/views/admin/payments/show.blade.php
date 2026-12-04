@extends('layouts.admin')
@section('title', 'پرداخت '.$payment->code)

@section('content')
    <div class="page-h">
        <div>
            <h1>پرداخت <code class="act">{{ $payment->code }}</code></h1>
            <p>مشتری: {{ $payment->customer->display_name }} ({{ $payment->customer->code }})</p>
        </div>
        <span class="bdg2 {{ $payment->status === 'confirmed' ? 'ok' : ($payment->status === 'rejected' ? 'dgr' : 'warn') }}" style="font-size:13px;padding:8px 16px">
            {{ $payment->status->label() }}
        </span>
    </div>

    <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:16px;align-items:start">
        <div class="card">
            <div class="card-h"><b>مشخصات پرداخت</b></div>
            <div class="card-b" style="font-size:13px;display:flex;flex-direction:column;gap:8px">
                <div>مبلغ: <b style="color:var(--gold-800);font-size:15px">{{ money_fa($payment->amount) }}</b></div>
                <div>روش: {{ ['cash' => 'نقدی', 'bank_transfer' => 'انتقال بانکی', 'online' => 'درگاه آنلاین', 'cheque' => 'چک'][$payment->method] ?? $payment->method }}</div>
                <div>تاریخ پرداخت: {{ j_datetime($payment->paid_at) }}</div>
                <div>شماره مرجع: <span dir="ltr">{{ $payment->reference_number ?? '—' }}</span></div>
                <div>
                    مربوط به:
                    @if($payment->order_id)
                        <a href="{{ route('admin.orders.show', $payment->order_id) }}" class="bdg2 new">{{ $payment->order->code }}</a>
                    @endif
                    @if($payment->contract_id)
                        <a href="{{ route('admin.contracts.show', $payment->contract_id) }}" class="bdg2 gld">{{ $payment->contract->code }}</a>
                    @endif
                    @if($payment->installment_id)
                        · قسط {{ to_fa($payment->installment?->number) }}
                    @endif
                </div>
                @if($payment->note)<div>یادداشت: {{ $payment->note }}</div>@endif
                <div class="muted">ثبت‌کننده: {{ $payment->creator?->fullname ?? '—' }} · {{ j_datetime($payment->created_at) }}</div>
                @if($payment->confirmed_by)
                    <div class="muted">تأییدکننده: {{ $payment->confirmer?->fullname }} · {{ j_datetime($payment->confirmed_at) }}</div>
                @endif
            </div>
        </div>

        @if($payment->status === 'pending')
            <div class="card">
                <div class="card-h"><b>اقدامات تأیید</b></div>
                <div class="card-b" style="display:flex;flex-direction:column;gap:10px">
                    @can('sales.payment.confirm')
                        <form method="POST" action="{{ route('admin.payments.confirm', $payment) }}" class="confirm-form" data-confirm="تأیید این پرداخت؟ وجه به‌عنوان وصول‌شده ثبت و وضعیت سفارش به‌روزرسانی می‌شود.">
                            @csrf
                            <button type="submit" class="btn btn-gold w-full"><x-icon name="check"/> تأیید وصول</button>
                        </form>
                    @else
                        <p class="muted">تأیید فقط توسط مدیر مالی انجام می‌شود.</p>
                    @endcan
                    @can('sales.payment.reject')
                        <details>
                            <summary class="btn btn-sec w-full">رد پرداخت</summary>
                            <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="form-grid" style="margin-top:10px">
                                @csrf
                                <div class="fg"><textarea name="note" rows="2" placeholder="دلیل رد (اختیاری)"></textarea></div>
                                <div><button type="submit" class="btn btn-sec">ثبت رد</button></div>
                            </form>
                        </details>
                    @endcan
                </div>
            </div>
        @else
            <div class="card">
                <div class="card-h"><b>اقدامات</b></div>
                <div class="card-b"><p class="muted">این پرداخت نهایی شده و تغییر وضعیت ندارد.</p></div>
            </div>
        @endif
    </div>
@endsection
