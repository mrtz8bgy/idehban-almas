@extends('layouts.admin')
@section('title', 'محصول جدید')

@section('content')
    <div class="page-h"><div><h1>افزودن محصول</h1><p>پس از ذخیره، تعرفه محصول را ثبت کنید</p></div></div>
    <div class="card" style="padding:20px">
        @include('admin.products._form', ['action' => route('admin.products.store')])
    </div>
@endsection
