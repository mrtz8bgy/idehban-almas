@extends('layouts.admin')
@section('title', 'تعرفه‌ها')

@section('content')
    <div class="page-h">
        <div><h1>تعرفه‌های نسخه‌دار</h1><p>تغییر تعرفه = رکورد جدید؛ تعرفه قبلی بسته می‌شود و سفارش‌های قبلی بدون تغییر می‌مانند</p></div>
        @can('catalog.price.create')
            <a href="{{ route('admin.prices.create') }}" class="btn btn-gold"><x-icon name="plus"/> تعرفه جدید</a>
        @endcan
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: نام محصول…">
            <select name="product">
                <option value="">همه محصولات</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}" @selected((string) $filters['product'] === (string) $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <select name="active">
                <option value="">همه تعرفه‌ها</option>
                <option value="1" @selected($filters['active'] === '1')>فقط فعال‌های جاری</option>
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr>
                <th>محصول</th><th>پلن</th><th>مبلغ</th><th>از تاریخ</th><th>تا تاریخ</th><th>تأییدکننده</th><th>وضعیت</th><th class="th-act">عملیات</th>
            </tr></thead>
            <tbody>
            @forelse($prices as $price)
                <tr>
                    <td><b>{{ $price->product?->name ?? '—' }}</b></td>
                    <td>{{ $price->plan?->title ?? 'قیمت پایه' }}</td>
                    <td>{{ money_fa($price->amount) }}</td>
                    <td>{{ j_date($price->valid_from) }}</td>
                    <td>{{ $price->valid_to ? j_datetime($price->valid_to) : '—' }}</td>
                    <td>{{ $price->approver?->fullname ?? '—' }}</td>
                    <td>
                        <span class="bdg2 {{ $price->is_active ? 'ok' : 'gld' }}">{{ $price->is_active ? 'فعال' : ($price->valid_to ? 'بسته‌شده' : 'در انتظار تأیید') }}</span>
                    </td>
                    <td class="td-act">
                        @if(! $price->is_active && ! $price->valid_to)
                            @can('catalog.price.approve')
                                <form method="POST" action="{{ route('admin.prices.approve', $price) }}" class="confirm-form" data-confirm="فعال‌سازی این تعرفه؛ تعرفه فعال قبلی بسته خواهد شد. ادامه؟">
                                    @csrf
                                    <button type="submit" class="btn btn-sec" style="font-size:11px;padding:5px 12px">تأیید و فعال‌سازی</button>
                                </form>
                            @else
                                <span class="muted">نیازمند مجوز تأیید</span>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted" style="text-align:center;padding:24px">تعرفه‌ای ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $prices->links() }}
@endsection
