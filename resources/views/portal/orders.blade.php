@extends('layouts.portal')
@section('title', 'سفارش‌های من')

@section('content')
    <div class="page-h"><div><h1>سفارش‌های من</h1><p>{{ to_fa($orders->total()) }} سفارش ثبت‌شده — قیمت‌ها لحظه ثبت سفارش (Snapshot)</p></div></div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کد</th><th>عنوان</th><th>مبلغ نهایی</th><th>پرداخت‌شده</th><th>وضعیت</th><th>تاریخ ثبت</th></tr></thead>
            <tbody>
            @forelse($orders as $o)
                <tr>
                    <td><code class="act">{{ $o->code }}</code></td>
                    <td>{{ $o->items->first()?->title ?? 'سفارش' }} @if($o->items->count() > 1)<small class="muted">(+{{ to_fa($o->items->count() - 1) }} قلم)</small>@endif</td>
                    <td><b>{{ money_fa($o->final_amount) }}</b></td>
                    <td>{{ money_fa($o->confirmedPaid(), false) }}</td>
                    <td><span class="bdg2 {{ $o->status->color() }}">{{ $o->status->label() }}</span></td>
                    <td>{{ j_date($o->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center;padding:24px">سفارشی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endsection
