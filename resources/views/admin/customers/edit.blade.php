@extends('layouts.admin')
@section('title', 'ویرایش مشتری')

@section('content')
    <div class="page-h">
        <div><h1>ویرایش مشتری: {{ $customer->display_name }}</h1><p>کد پرونده: {{ $customer->code }}</p></div>
        <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sec">بازگشت به پرونده</a>
    </div>
    @include('admin.customers._form', ['action' => route('admin.customers.update', $customer)])
@endsection
