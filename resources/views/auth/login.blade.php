@extends('layouts.auth')
@section('title', 'ورود به سامانه')

@section('content')
    <h2 class="auth-title">ورود به سامانه</h2>

    <form method="POST" action="{{ route('login.store') }}" class="auth-form">
        @csrf
        <div class="fg">
            <label for="login">موبایل یا ایمیل <span class="req">*</span></label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus
                   class="{{ $errors->has('login') ? 'is-invalid' : '' }}" dir="auto">
            @error('login')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="password">رمز عبور <span class="req">*</span></label>
            <input type="password" id="password" name="password" required
                   class="{{ $errors->has('password') ? 'is-invalid' : '' }}">
            @error('password')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg row-between">
            <label class="chk"><input type="checkbox" name="remember"> مرا به خاطر بسپار</label>
            <a href="{{ route('password.request') }}" class="link">فراموشی رمز عبور؟</a>
        </div>

        <button type="submit" class="btn btn-gold w-full">ورود</button>
    </form>

    <p class="auth-alt">حساب ندارید؟ <a href="{{ route('register') }}">ثبت‌نام کنید</a></p>
@endsection
