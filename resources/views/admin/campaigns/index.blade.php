@extends('layouts.admin')
@section('title', 'کمپین‌ها')

@section('content')
    <div class="page-h">
        <div><h1>کمپین‌های بازاریابی</h1><p>کمپین فعال با کد کمپین در فرم سفارش سایت قابل استفاده است</p></div>
        @can('catalog.campaign.create')
            <a href="{{ route('admin.campaigns.create') }}" class="btn btn-gold"><x-icon name="plus"/> کمپین جدید</a>
        @endcan
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>کمپین</th><th>کد کمپین</th><th>از</th><th>تا</th><th>سفارش‌ها</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($campaigns as $campaign)
                @php $expired = $campaign->ends_at && $campaign->ends_at->isPast(); @endphp
                <tr>
                    <td><b>{{ $campaign->title }}</b>@if($campaign->description)<small class="muted block">{{ Str::limit($campaign->description, 60) }}</small>@endif</td>
                    <td><code class="act" dir="ltr">{{ $campaign->slug }}</code></td>
                    <td>{{ $campaign->starts_at ? j_date($campaign->starts_at) : '—' }}</td>
                    <td>{{ $campaign->ends_at ? j_date($campaign->ends_at) : '—' }}</td>
                    <td>{{ to_fa($campaign->orders()->count()) }}</td>
                    <td>
                        <span class="bdg2 {{ $campaign->is_active && ! $expired ? 'ok' : 'gld' }}">
                            {{ $campaign->is_active ? ($expired ? 'منقضی‌شده' : 'فعال') : 'غیرفعال' }}
                        </span>
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            @can('catalog.campaign.edit')
                                <a href="{{ route('admin.campaigns.edit', $campaign) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                            @endcan
                            @can('catalog.campaign.delete')
                                <form method="POST" action="{{ route('admin.campaigns.destroy', $campaign) }}" class="confirm-form" data-confirm="حذف کمپین؟">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">کمپینی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $campaigns->links() }}
@endsection
