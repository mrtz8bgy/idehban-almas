@extends('layouts.admin')
@section('title', 'سفارش‌ها')

@section('content')
    <div class="page-h">
        <div><h1>سفارش‌ها</h1><p>مدیریت چرخه فروش — سفارش‌های سایت با کد معرف ثبت‌شده</p></div>
        @can('sales.order.create')
            <a href="{{ route('admin.orders.create') }}" class="btn btn-gold"><x-icon name="plus"/> سفارش دستی</a>
        @endcan
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-b">
            <div class="funnel">
                <a href="{{ route('admin.orders.index') }}" class="funnel-chip {{ ! $filters['status'] ? 'on' : '' }}">
                    <span class="bdg2 gld">همه</span><b>{{ to_fa(array_sum($counts->all())) }}</b>
                </a>
                @foreach($statuses as $st)
                    <a href="{{ route('admin.orders.index', ['status' => $st->value]) }}"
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
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: کد سفارش، مشتری، موبایل، کد معرف…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <select name="source">
                <option value="">همه منابع</option>
                <option value="site" @selected($filters['source'] === 'site')>وب‌سایت</option>
                <option value="admin" @selected($filters['source'] === 'admin')>ثبت دستی</option>
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr>
                <th>کد سفارش</th><th>مشتری</th><th>محصول</th><th>مبلغ نهایی</th><th>منبع</th><th>کد معرف</th><th>وضعیت</th><th>تاریخ ثبت</th><th class="th-act">عملیات</th>
            </tr></thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td><code class="act">{{ $order->code }}</code></td>
                    <td>
                        @can('crm.customer.view')
                            <a href="{{ route('admin.customers.show', $order->customer) }}">{{ $order->customer->display_name }}</a>
                        @else
                            {{ $order->customer->display_name }}
                        @endcan
                    </td>
                    <td>{{ $order->items->first()?->product_name ?? '—' }}@if($order->items->first()?->plan_title)<small class="muted block">{{ $order->items->first()->plan_title }}</small>@endif</td>
                    <td>{{ money_fa($order->final_amount) }}</td>
                    <td><span class="bdg2 {{ $order->source === 'site' ? 'new' : 'gld' }}">{{ $order->source === 'site' ? 'وب‌سایت' : 'دستی' }}</span></td>
                    <td>
                        @if($order->ref_code)
                            <code class="act" dir="ltr">{{ $order->ref_code }}</code>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td><span class="bdg2 {{ $order->status->color() }}">{{ $order->status->label() }}</span></td>
                    <td>{{ j_datetime($order->created_at) }}</td>
                    <td class="td-act">
                        <div class="acts">
                            <a href="{{ route('admin.orders.show', $order) }}" class="ict" title="جزئیات"><x-icon name="eye"/></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted" style="text-align:center;padding:24px">سفارشی در محدوده شما ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endsection
