@extends('layouts.admin')
@section('title', 'پیش‌فاکتور '.$quotation->code)

@section('content')
    <div class="page-h">
        <div>
            <h1>پیش‌فاکتور <code class="act">{{ $quotation->code }}</code>
                <span class="bdg2 gld">نسخه {{ to_fa($quotation->version) }}</span></h1>
            <p>سفارش {{ $quotation->order->code }} — مشتری: {{ $quotation->order->customer->display_name }}</p>
        </div>
        <div style="display:flex;gap:8px">
            @if($quotation->status === \App\Enums\QuotationStatus::Draft)
                @can('sales.quotation.send')
                    <form method="POST" action="{{ route('admin.quotations.send', $quotation) }}">
                        @csrf
                        <button type="submit" class="btn btn-gold">ارسال به مشتری</button>
                    </form>
                @endcan
            @endif
            @if($quotation->status === \App\Enums\QuotationStatus::Sent)
                @can('sales.quotation.send')
                    <form method="POST" action="{{ route('admin.quotations.accept', $quotation) }}">
                        @csrf
                        <button type="submit" class="btn btn-gold">ثبت پذیرش مشتری</button>
                    </form>
                    <form method="POST" action="{{ route('admin.quotations.reject', $quotation) }}" class="confirm-form" data-confirm="ثبت رد پیش‌فاکتور؟">
                        @csrf
                        <button type="submit" class="btn btn-sec">ثبت رد</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    {{-- برگ پیش‌فاکتور --}}
    <div class="card" style="max-width:760px;margin:0 auto">
        <div class="card-b" style="padding:26px">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid var(--gold);padding-bottom:14px">
                <div>
                    <b style="font-size:16px">پیش‌فاکتور فروش {{ setting('site_name') }}</b>
                    <div class="muted" style="margin-top:4px">کد: <code class="act">{{ $quotation->code }}</code> · نسخه {{ to_fa($quotation->version) }}</div>
                </div>
                <div style="text-align:left;font-size:12px" class="muted">
                    <div>تاریخ صدور: {{ j_date($quotation->issued_at) }}</div>
                    <div>اعتبار تا: {{ $quotation->valid_until ? j_date($quotation->valid_until) : '—' }}</div>
                    <div>وضعیت: {{ $quotation->status->label() }}</div>
                </div>
            </div>

            <div style="margin:14px 0;font-size:13px">
                <b>مشتری:</b> {{ $quotation->order->customer->display_name }} ({{ $quotation->order->customer->code }})
                · موبایل: <span dir="ltr">{{ to_fa($quotation->order->customer->mobile) }}</span>
                @if($quotation->order->customer->email) · ایمیل: {{ $quotation->order->customer->email }}@endif
            </div>

            <table class="tbl" style="margin-top:8px">
                <thead><tr><th>#</th><th>شرح</th><th>قیمت واحد</th><th>تعداد</th><th>جمع</th></tr></thead>
                <tbody>
                @forelse($quotation->order->items as $i => $item)
                    <tr>
                        <td>{{ to_fa($i + 1) }}</td>
                        <td><b>{{ $item->product_name }}</b>@if($item->plan_title)<small class="muted block">پلن: {{ $item->plan_title }}</small>@endif</td>
                        <td>{{ money_fa($item->unit_price) }}</td>
                        <td>{{ to_fa($item->quantity) }}</td>
                        <td>{{ money_fa($item->line_total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted" style="text-align:center;padding:16px">قلمی ثبت نشده است.</td></tr>
                @endforelse
                </tbody>
            </table>

            <div style="margin-top:16px;font-size:13px;display:flex;flex-direction:column;gap:4px;max-width:320px;margin-right:auto;text-align:left">
                <div style="display:flex;justify-content:space-between"><span>جمع کل:</span><b>{{ money_fa($quotation->subtotal) }}</b></div>
                <div style="display:flex;justify-content:space-between"><span>تخفیف:</span><b>{{ money_fa($quotation->discount_amount) }}</b></div>
                <div style="display:flex;justify-content:space-between;border-top:1px dashed var(--bd);padding-top:6px;font-size:14px">
                    <span>مبلغ نهایی:</span><b style="color:var(--gold-800)">{{ money_fa($quotation->total) }}</b>
                </div>
            </div>

            @if($quotation->note)
                <div style="margin-top:16px;font-size:12.5px" class="muted">یادداشت: {{ $quotation->note }}</div>
            @endif
            <div style="margin-top:10px;font-size:12.5px" class="muted">
                صدور‌کننده: {{ $quotation->creator?->fullname ?? '—' }} · این پیش‌فاکتور بر اساس تعرفه‌های فعال زمان صدور است.
            </div>
        </div>
    </div>
@endsection
