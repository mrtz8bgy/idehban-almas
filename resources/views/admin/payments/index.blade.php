@extends('layouts.admin')
@section('title', 'پرداخت‌ها')

@section('content')
    <div class="page-h">
        <div><h1>پرداخت‌ها</h1><p>ثبت و تأیید پرداخت‌ها — وجه فقط با تأیید مدیر مالی وصول‌شده است</p></div>
        @can('sales.payment.create')
            <a href="{{ route('admin.payments.create') }}" class="btn btn-gold"><x-icon name="plus"/> ثبت پرداخت</a>
        @endcan
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-b">
            <div class="funnel">
                <a href="{{ route('admin.payments.index') }}" class="funnel-chip {{ ! $filters['status'] ? 'on' : '' }}">
                    <span class="bdg2 gld">همه</span><b>{{ to_fa(array_sum($counts->all())) }}</b>
                </a>
                @foreach($statuses as $st)
                    <a href="{{ route('admin.payments.index', ['status' => $st->value]) }}"
                       class="funnel-chip {{ $filters['status'] === $st->value ? 'on' : '' }}">
                        <span class="bdg2 {{ $st->value === 'confirmed' ? 'ok' : ($st->value === 'rejected' ? 'dgr' : 'warn') }}">{{ $st->label() }}</span>
                        <b>{{ to_fa($counts[$st->value] ?? 0) }}</b>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد پرداخت، شماره مرجع، مشتری…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>مشتری</th><th>مربوط به</th><th>مبلغ</th><th>روش</th><th>شماره مرجع</th><th>تاریخ</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td><code class="act">{{ $payment->code }}</code></td>
                    <td>{{ $payment->customer->display_name }}</td>
                    <td>
                        @if($payment->order_id)
                            <a href="{{ route('admin.orders.show', $payment->order_id) }}" class="bdg2 new">{{ $payment->order->code }}</a>
                        @elseif($payment->contract_id)
                            <a href="{{ route('admin.contracts.show', $payment->contract_id) }}" class="bdg2 gld">{{ $payment->contract->code }}</a>
                        @endif
                    </td>
                    <td>{{ money_fa($payment->amount) }}</td>
                    <td>{{ ['cash' => 'نقدی', 'bank_transfer' => 'انتقال بانکی', 'online' => 'درگاه آنلاین', 'cheque' => 'چک'][$payment->method] ?? $payment->method }}</td>
                    <td dir="ltr">{{ $payment->reference_number ?? '—' }}</td>
                    <td>{{ j_datetime($payment->paid_at) }}</td>
                    <td>
                        <span class="bdg2 {{ $payment->status === 'confirmed' ? 'ok' : ($payment->status === 'rejected' ? 'dgr' : 'warn') }}">
                            {{ $payment->status->label() }}
                        </span>
                        @if($payment->confirmed_by)
                            <small class="muted block">{{ $payment->confirmer?->fullname }}</small>
                        @endif
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            <a href="{{ route('admin.payments.show', $payment) }}" class="ict" title="جزئیات"><x-icon name="eye"/></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center;padding:24px">پرداختی در محدوده شما ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
@endsection
