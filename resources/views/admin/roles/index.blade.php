@extends('layouts.admin')
@section('title', 'نقش‌ها')

@section('content')
    <div class="page-h">
        <div><h1>نقش‌ها</h1><p>مدیریت نقش‌ها و اتصال مجوزها</p></div>
        @can('org.role.create')
            <a href="{{ route('admin.roles.create') }}" class="btn btn-gold"><x-icon name="plus"/> نقش جدید</a>
        @endcan
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>عنوان</th><th>نام سیستمی</th><th>مجوزها</th><th>کاربران</th><th>نوع</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @foreach($roles as $role)
                <tr>
                    <td><b>{{ $role->title }}</b>@if($role->description)<small class="muted block">{{ $role->description }}</small>@endif</td>
                    <td><code class="act">{{ $role->name }}</code></td>
                    <td>{{ to_fa($role->permissions_count) }}</td>
                    <td>{{ to_fa($role->users_count) }}</td>
                    <td>
                        @if($role->is_system)<x-badge color="gld">سیستمی</x-badge>
                        @else<x-badge>سفارشی</x-badge>@endif
                    </td>
                    <td class="td-act">
                        <div class="acts">
                            @can('org.role.edit')
                                <a href="{{ route('admin.roles.edit', $role) }}" class="ict" title="ویرایش"><x-icon name="edit"/></a>
                            @endcan
                            @can('org.role.delete')
                                @if(!$role->is_system)
                                    <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" data-confirm="حذف نقش «{{ $role->title }}»؟">
                                        @csrf @method('DELETE')
                                        <button class="ict dgr" title="حذف"><x-icon name="trash"/></button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
