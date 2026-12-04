@extends('layouts.admin')
@section('title', 'شرح وظایف')

@section('content')
    <div class="page-h">
        <div><h1>شرح وظایف</h1><p>تعریف مسئولیت‌ها برای واحدها و نقش‌ها</p></div>
        @can('org.job_description.create')
            <a href="{{ route('admin.job-descriptions.create') }}" class="btn btn-gold"><x-icon name="plus"/> شرح وظیفه جدید</a>
        @endcan
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>عنوان</th><th>واحد</th><th>شاخص ارزیابی</th><th>انتساب‌ها</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($descriptions as $jd)
                <tr>
                    <td><b>{{ $jd->title }}</b></td>
                    <td>{{ $jd->department?->title ?? '—' }}</td>
                    <td>{{ $jd->kpi_measure ?? '—' }}</td>
                    <td>{{ to_fa($jd->assignments_count) }}</td>
                    <td>
                        @if($jd->is_active)<x-badge color="ok">فعال</x-badge>@else<x-badge color="warn">غیرفعال</x-badge>@endif
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            @can('org.job_description.edit')
                                <a href="{{ route('admin.job-descriptions.edit', $jd) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                            @endcan
                            @can('org.job_description.delete')
                                <form action="{{ route('admin.job-descriptions.destroy', $jd) }}" method="POST" data-confirm="حذف شرح وظیفه «{{ $jd->title }}» و همه انتساب‌های آن؟">
                                    @csrf @method('DELETE')
                                    <button class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><x-icon name="file"/><p>هنوز شرح وظیفه‌ای ثبت نشده است.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $descriptions->links('vendor.pagination.default') }}
    </div>
@endsection
