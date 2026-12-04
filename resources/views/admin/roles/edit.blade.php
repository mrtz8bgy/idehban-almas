@extends('layouts.admin')
@section('title', 'ویرایش نقش')

@section('content')
    <div class="page-h"><div><h1>ویرایش نقش: {{ $role->title }}</h1>
        <p>@if($role->is_system) نقش سیستمی — نام سیستمی قابل تغییر نیست @else نقش سفارشی @endif ·
            {{ to_fa($role->users()->count()) }} کاربر وابسته</p></div></div>

    <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="form-grid">
        @csrf @method('PUT')
        <div class="card">
            <div class="card-h"><b>اطلاعات نقش</b></div>
            <div class="card-b grid-form">
                <x-input name="title" label="عنوان نقش" :value="$role->title" required/>
                <x-input name="name" label="نام سیستمی" :value="$role->name" required dir="ltr"
                         :hint="$role->is_system ? 'نقش سیستمی — غیرقابل تغییر' : ''"
                         @if($role->is_system) readonly @endif/>
                <x-textarea name="description" label="توضیحات" :value="$role->description" :rows="2"/>
            </div>
        </div>

        <div class="card">
            <div class="card-h"><b>مجوزها</b></div>
            <div class="card-b">
                @include('admin.roles._permissions', ['selected' => $role->permissions->pluck('name')->all()])
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-gold">ذخیره تغییرات</button>
            <a href="{{ route('admin.roles.index') }}" class="btn btn-sec">انصراف</a>
        </div>
    </form>
@endsection
