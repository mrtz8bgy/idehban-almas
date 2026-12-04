@extends('layouts.admin')
@section('title', 'مشتریان')

@section('content')
    <div class="page-h">
        <div><h1>مشتریان</h1><p>پرونده مرکزی مشتریان — فقط پرونده‌های دارای مجوز شما نمایش داده می‌شود</p></div>
        @can('crm.customer.create')
            <a href="{{ route('admin.customers.create') }}" class="btn btn-gold"><x-icon name="plus"/> مشتری جدید</a>
        @endcan
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: نام، موبایل، کد پرونده…">
            <select name="status">
                <option value="">همه وضعیت‌ها</option>
                <option value="active" @selected($filters['status'] === 'active')>فعال</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>غیرفعال</option>
                <option value="blocked" @selected($filters['status'] === 'blocked')>مسدود</option>
            </select>
            @if($owners->isNotEmpty())
                <select name="owner">
                    <option value="">همه مسئولان</option>
                    @foreach($owners as $o)
                        <option value="{{ $o->id }}" @selected((string) $filters['owner'] === (string) $o->id)>{{ $o->fullname }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr>
                <th>کد</th><th>نام / شرکت</th><th>موبایل</th><th>شهر</th><th>مسئول پرونده</th><th>منبع جذب</th><th>وضعیت</th><th class="th-act">عملیات</th>
            </tr></thead>
            <tbody>
            @forelse($customers as $customer)
                <tr>
                    <td><code class="act">{{ $customer->code }}</code></td>
                    <td><b>{{ $customer->display_name }}</b>
                        <small class="muted block">{{ \App\Enums\CustomerType::from($customer->type)->label() }}</small></td>
                    <td dir="ltr">{{ to_fa($customer->mobile) }}</td>
                    <td>{{ $customer->city ?? '—' }}</td>
                    <td>{{ $customer->owner?->fullname ?? '—' }}</td>
                    <td>{{ $customer->acquisition_source ?? '—' }}</td>
                    <td>
                        @php $st = ['active' => ['فعال', 'ok'], 'inactive' => ['غیرفعال', 'warn'], 'blocked' => ['مسدود', 'dgr']][$customer->status]; @endphp
                        <x-badge color="{{ $st[1] }}">{{ $st[0] }}</x-badge>
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="ict" title="پرونده مشتری"><x-icon name="eye"/></a>
                            @can('crm.customer.edit')
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                            @endcan
                            @can('crm.customer.delete')
                                <form action="{{ route('admin.customers.destroy', $customer) }}" method="POST" data-confirm="حذف پرونده «{{ $customer->display_name }}»؟">
                                    @csrf @method('DELETE')
                                    <button class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty"><x-icon name="users"/><p>پرونده مشتری‌ای یافت نشد.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $customers->links('vendor.pagination.default') }}
    </div>
@endsection
