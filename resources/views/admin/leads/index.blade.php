@extends('layouts.admin')
@section('title', 'سرنخ‌ها')

@section('content')
    <div class="page-h">
        <div><h1>سرنخ‌ها و قیف فروش</h1><p>مدیریت مراحل فروش و نرخ تبدیل</p></div>
        @can('crm.lead.create')
            <a href="{{ route('admin.leads.create') }}" class="btn btn-gold"><x-icon name="plus"/> سرنخ جدید</a>
        @endcan
    </div>

    {{-- گزارش نرخ تبدیل --}}
    <div class="card" style="margin-bottom:16px">
        <div class="card-h"><b>قیف فروش
                @if(!is_null($winRate))
                    <span class="bdg2 gld" style="margin-right:8px">نرخ تبدیل: {{ to_fa(str_replace('.', '٫', number_format($winRate, 1))) }}٪</span>
                @endif
            </b>
            <span class="muted">مجموع سرنخ‌های در محدوده شما: {{ to_fa($totalLeads) }}</span></div>
        <div class="card-b">
            <div class="funnel">
                @foreach($statuses as $st)
                    <a href="{{ route('admin.leads.index', ['status' => $st->id]) }}"
                       class="funnel-chip {{ $filters['status'] == $st->id ? 'on' : '' }}">
                        <span class="bdg2 {{ $st->color }}">{{ $st->title }}</span>
                        <b>{{ to_fa($counts[$st->id] ?? 0) }}</b>
                    </a>
                @endforeach
                <a href="{{ route('admin.leads.index') }}" class="funnel-chip {{ !$filters['status'] ? 'on' : '' }}">
                    <span class="bdg2 gld">همه</span><b>{{ to_fa($totalLeads) }}</b>
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <form method="GET" class="filters">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="جست‌وجو: نام، موبایل، کد سرنخ…">
            <select name="status">
                <option value="">همه مراحل</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->id }}" @selected((string) $filters['status'] === (string) $st->id)>{{ $st->title }}</option>
                @endforeach
            </select>
            <select name="converted">
                <option value="">همه (تبدیل‌شده و نشده)</option>
                <option value="1" @selected($filters['converted'] === '1')>تبدیل‌شده به مشتری</option>
                <option value="0" @selected($filters['converted'] === '0')>هنوز تبدیل نشده</option>
            </select>
            <button type="submit" class="btn btn-sec">اعمال فیلتر</button>
        </form>

        <table class="tbl">
            <thead><tr>
                <th>کد</th><th>نام</th><th>موبایل</th><th>مرحله</th><th>منبع</th><th>مسئول</th><th>پیگیری بعدی</th><th>تبدیل</th><th class="th-act">عملیات</th>
            </tr></thead>
            <tbody>
            @forelse($leads as $lead)
                <tr>
                    <td><code class="act">{{ $lead->code }}</code></td>
                    <td><b>{{ $lead->full_name }}</b></td>
                    <td dir="ltr">{{ to_fa($lead->mobile) }}</td>
                    <td><x-badge color="{{ $lead->status?->color }}">{{ $lead->status?->title }}</x-badge></td>
                    <td>{{ $lead->source?->title ?? '—' }}</td>
                    <td>{{ $lead->owner?->fullname ?? '—' }}</td>
                    <td>{{ $lead->follow_up_at ? j_datetime($lead->follow_up_at) : '—' }}</td>
                    <td>
                        @if($lead->isConverted())
                            <a href="{{ route('admin.customers.show', $lead->convertedCustomer) }}" class="bdg2 ok">{{ $lead->convertedCustomer->code }}</a>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            <a href="{{ route('admin.leads.show', $lead) }}" class="ict" title="جزئیات"><x-icon name="eye"/></a>
                            @can('crm.lead.edit')
                                <a href="{{ route('admin.leads.edit', $lead) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                            @endcan
                            @can('crm.lead.delete')
                                <form action="{{ route('admin.leads.destroy', $lead) }}" method="POST" data-confirm="حذف سرنخ «{{ $lead->full_name }}»؟">
                                    @csrf @method('DELETE')
                                    <button class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty"><x-icon name="target"/><p>سرنخی یافت نشد.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $leads->links('vendor.pagination.default') }}
    </div>
@endsection
