@extends('layouts.auth')
@section('title', 'فراموشی رمز عبور')

@section('content')
    <h2 class="auth-title">بازیابی رمز عبور</h2>
    <p class="auth-desc">ایمیل حساب خود را وارد کنید تا لینک بازنشانی برایتان ارسال شود.</p>

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf
        <div class="fg">
            <label for="email">ایمیل <span class="req">*</span></label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required dir="ltr"
                   class="{{ $errors->has('email') ? 'is-invalid' : '' }}">
            @error('email')<div class="err">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-gold w-full">ارسال لینک بازنشانی</button>
    </form>

    <p class="auth-alt"><a href="{{ route('login') }}">بازگشت به ورود</a></p>
@endsection
