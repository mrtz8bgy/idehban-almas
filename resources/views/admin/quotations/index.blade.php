@extends('layouts.admin')
@section('title', 'پیش‌فاکتورها')

@section('content')
    <div class="page-h"><div><h1>پیش‌فاکتورها</h1><p>پیش‌فاکتورهای نسخه‌دار — هر صدور مجدد نسخه جدید است</p></div></div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد پیش‌فاکتور یا مشتری…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr><th>کد</th><th>سفارش</th><th>مشتری</th><th>مبلغ</th><th>نسخه</th><th>صدور</th><th>اعتبار تا</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($quotations as $quotation)
                <tr>
                    <td><code class="act">{{ $quotation->code }}</code></td>
                    <td><code>{{ $quotation->order->code }}</code></td>
                    <td>{{ $quotation->order->customer->display_name }}</td>
                    <td>{{ money_fa($quotation->total) }}</td>
                    <td>{{ to_fa($quotation->version) }}</td>
                    <td>{{ j_date($quotation->issued_at) }}</td>
                    <td>{{ $quotation->valid_until ? j_date($quotation->valid_until) : '—' }}</td>
                    <td>
                        <span class="bdg2 {{ $quotation->status === \App\Enums\QuotationStatus::Accepted ? 'ok' : ($quotation->status === \App\Enums\QuotationStatus::Rejected ? 'dgr' : 'gld') }}">
                            {{ $quotation->status->label() }}
                        </span>
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            <a href="{{ route('admin.quotations.show', $quotation) }}" class="ict" title="نمایش"><x-icon name="eye"/></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center;padding:24px">پیش‌فاکتوری در محدوده شما موجود نیست.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $quotations->links() }}
@endsection
