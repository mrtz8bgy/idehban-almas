@extends('layouts.admin')
@section('title', 'اسلایدر سایت')

@section('content')
    <div class="page-h">
        <div><h1>اسلایدر صفحه اصلی</h1><p>مدیریت تصاویر اسلایدر سایت — افزودن، ویرایش، ترتیب و فعال/غیرفعال‌سازی</p></div>
        @can('system.slider.manage')
            <a href="{{ route('admin.slider.create') }}" class="btn btn-gold"><x-icon name="plus"/> اسلاید جدید</a>
        @endcan
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>تصویر</th><th>عنوان</th><th>ترتیب</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @forelse($slides as $slide)
                <tr>
                    <td><img src="{{ asset($slide->image_path) }}" alt="{{ $slide->title ?? '' }}" style="width:120px;height:46px;object-fit:cover;border-radius:8px;border:1px solid #2A2F3A"></td>
                    <td><b>{{ $slide->title ?? '—' }}</b></td>
                    <td>{{ to_fa($slide->sort) }}</td>
                    <td>
                        @if($slide->is_active)<x-badge color="ok">فعال</x-badge>@else<x-badge color="warn">غیرفعال</x-badge>@endif
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            @can('system.slider.manage')
                                <a href="{{ route('admin.slider.edit', $slide) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                                <form action="{{ route('admin.slider.destroy', $slide) }}" method="POST" data-confirm="حذف این اسلاید از اسلایدر؟">
                                    @csrf @method('DELETE')
                                    <button class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty"><x-icon name="star"/><p>هنوز اسلایدی ثبت نشده است.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
