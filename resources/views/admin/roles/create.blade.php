@extends('layouts.admin')
@section('title', 'افزودن نقش')

@section('content')
    <div class="page-h"><div><h1>افزودن نقش</h1><p>تعریف نقش جدید و انتخاب مجوزها</p></div></div>

    <form method="POST" action="{{ route('admin.roles.store') }}" class="form-grid">
        @csrf
        <div class="card">
            <div class="card-h"><b>اطلاعات نقش</b></div>
            <div class="card-b grid-form">
                <x-input name="title" label="عنوان نقش" required hint="مثلاً: مدیر فروش شمال"/>
                <x-input name="name" label="نام سیستمی" required dir="ltr" hint="حروف کوچک لاتین، عدد و زیرخط — مثل sales_manager_north"/>
                <x-textarea name="description" label="توضیحات" :rows="2"/>
            </div>
        </div>

        <div class="card">
            <div class="card-h"><b>مجوزها</b></div>
            <div class="card-b">
                @include('admin.roles._permissions')
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-gold">ذخیره نقش</button>
            <a href="{{ route('admin.roles.index') }}" class="btn btn-sec">انصراف</a>
        </div>
    </form>
@endsection
