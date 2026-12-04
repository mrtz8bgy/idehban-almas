@extends('layouts.admin')
@section('title', 'افزودن مشتری')

@section('content')
    <div class="page-h"><div><h1>افزودن پرونده مشتری</h1><p>کد پرونده به‌صورت خودکار تولید می‌شود</p></div></div>
    @include('admin.customers._form', ['action' => route('admin.customers.store')])
@endsection
