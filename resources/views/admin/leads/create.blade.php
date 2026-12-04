@extends('layouts.admin')
@section('title', 'افزودن سرنخ')

@section('content')
    <div class="page-h"><div><h1>ثبت سرنخ جدید</h1><p>کد سرنخ و مرحله «جدید» به‌صورت خودکار تنظیم می‌شود</p></div></div>
    @include('admin.leads._form', ['action' => route('admin.leads.store')])
@endsection
