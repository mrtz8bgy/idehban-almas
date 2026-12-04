@extends('layouts.portal')
@section('title', 'پرداخت‌های من')

@section('content')
    <div class="page-h"><div><h1>پرداخت‌های من</h1><p>فقط پرداخت‌های واقعی ثبت‌شده روی سفارش‌های شما</p></div></div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کد</th><th>سفارش</th><th>مبلغ</th><th>روش</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody>
            @forelse($payments as $p)
                <tr>
                    <td><code class="act">{{ $p->code }}</code></td>
                    <td>{{ $p->order->code ?? '—' }}</td>
                    <td><b>{{ money_fa($p->amount) }}</b></td>
                    <td>{{ ['cash' => 'نقدی', 'bank_transfer' => 'انتقال بانکی', 'online' => 'آنلاین', 'cheque' => 'چک'][$p->method] ?? $p->method }}</td>
                    <td><span class="bdg2 {{ $p->status->color() }}">{{ $p->status->label() }}</span></td>
                    <td>{{ j_date($p->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:24px">پرداختی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
@endsection
