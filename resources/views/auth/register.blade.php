@extends('layouts.auth')
@section('title', 'ثبت‌نام')

@section('content')
    <h2 class="auth-title">ساخت حساب جدید</h2>

    <form method="POST" action="{{ route('register.store') }}" class="auth-form">
        @csrf
        <div class="fg">
            <label for="fullname">نام و نام خانوادگی <span class="req">*</span></label>
            <input type="text" id="fullname" name="fullname" value="{{ old('fullname') }}" required
                   class="{{ $errors->has('fullname') ? 'is-invalid' : '' }}">
            @error('fullname')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="mobile">شماره موبایل <span class="req">*</span></label>
            <input type="text" id="mobile" name="mobile" value="{{ old('mobile') }}" required dir="ltr"
                   placeholder="09xxxxxxxxx" class="{{ $errors->has('mobile') ? 'is-invalid' : '' }}">
            @error('mobile')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="email">ایمیل <small>(اختیاری)</small></label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" dir="ltr"
                   class="{{ $errors->has('email') ? 'is-invalid' : '' }}">
            @error('email')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="password">رمز عبور <span class="req">*</span></label>
            <input type="password" id="password" name="password" required dir="ltr"
                   class="{{ $errors->has('password') ? 'is-invalid' : '' }}">
            <div class="hint">حداقل ۸ کاراکتر شامل حرف و رقم</div>
            @error('password')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="password_confirmation">تکرار رمز عبور <span class="req">*</span></label>
            <input type="password" id="password_confirmation" name="password_confirmation" required dir="ltr">
        </div>

        <button type="submit" class="btn btn-gold w-full">ثبت‌نام</button>
    </form>

    <p class="auth-alt">قبلاً ثبت‌نام کرده‌اید؟ <a href="{{ route('login') }}">وارد شوید</a></p>
@endsection
