@extends('layouts.admin')
@section('title', 'واحدهای سازمانی')

@section('content')
    <div class="page-h">
        <div><h1>واحدهای سازمانی</h1><p>ساختار سازمانی شرکت</p></div>
        @can('org.department.create')
            <a href="{{ route('admin.departments.create') }}" class="btn btn-gold"><x-icon name="plus"/> واحد جدید</a>
        @endcan
    </div>

    <div class="card">
        <table class="tbl">
            <thead><tr><th>عنوان</th><th>کد</th><th>مدیر</th><th>کاربران</th><th>وضعیت</th><th class="th-act">عملیات</th></tr></thead>
            <tbody>
            @foreach($tree as $node)
                @include('admin.departments._row', ['node' => $node, 'depth' => 0])
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
