@extends('layouts.admin')
@section('title', 'ویرایش کاربر')

@section('content')
    <div class="page-h">
        <div><h1>ویرایش کاربر: {{ $user->fullname }}</h1>
            <p>کد: {{ to_fa($user->id) }} · آخرین ورود: {{ j_datetime($user->last_login_at) }}</p></div>
        <a href="{{ route('profile.edit') }}" class="btn btn-sec">پروفایل من</a>
    </div>

    @include('admin.users._form', ['action' => route('admin.users.update', $user)])

    <div class="card mt">
        <div class="card-h"><b>تغییر رمز عبور دستی</b></div>
        <div class="card-b">
            <p class="muted">برای تعیین رمز جدید، مقدار «رمز عبور» را در بخش اطلاعات اصلی وارد کنید (خالی = بدون تغییر).</p>
        </div>
    </div>
@endsection
