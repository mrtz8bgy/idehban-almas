@extends('layouts.portal')
@section('title', 'پروفایل من')

@section('content')
    <div class="page-h"><div><h1>پروفایل من</h1><p>اطلاعات پرونده شما در سامانه — برای اصلاحات با پشتیبانی تماس بگیرید</p></div></div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start">
        <div class="card">
            <div class="card-h"><b>اطلاعات پرونده</b></div>
            <div class="card-b" style="font-size:13px;display:flex;flex-direction:column;gap:8px">
                <div>نام: <b>{{ $customer->display_name }}</b></div>
                <div>کد پرونده: {{ $customer->code }}</div>
                <div>نوع: {{ $customer->type === 'legal' ? 'حقوقی' : 'حقیقی' }}</div>
                <div>موبایل: <span dir="ltr">{{ to_fa($customer->mobile) }}</span></div>
                @if($customer->email)<div>ایمیل: {{ $customer->email }}</div>@endif
                @if($customer->city)<div>شهر: {{ $customer->city }}</div>@endif
                @if($customer->address)<div>نشانی: {{ $customer->address }}</div>@endif
            </div>
        </div>
        <div class="card">
            <div class="card-h"><b>حساب کاربری</b></div>
            <div class="card-b" style="font-size:13px;display:flex;flex-direction:column;gap:8px">
                <div>نام کاربری: {{ $user->fullname }}</div>
                <div>کد کاربر: {{ $user->code }}</div>
                <div>موبایل ورود: <span dir="ltr">{{ to_fa($user->mobile) }}</span></div>
                <div>نقش: مشتری</div>
            </div>
        </div>
    </div>
@endsection
