@extends('layouts.admin')
@section('title', 'افزودن کاربر')

@section('content')
    <div class="page-h"><div><h1>افزودن کاربر</h1><p>ایجاد حساب کاربری جدید در سامانه</p></div></div>

    @include('admin.users._form', ['action' => route('admin.users.store')])
@endsection
