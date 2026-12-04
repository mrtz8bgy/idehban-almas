@extends('layouts.auth')
@section('title', 'بازنشانی رمز عبور')

@section('content')
    <h2 class="auth-title">تعیین رمز عبور جدید</h2>

    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="fg">
            <label for="email">ایمیل <span class="req">*</span></label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required dir="ltr"
                   class="{{ $errors->has('email') ? 'is-invalid' : '' }}">
            @error('email')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="password">رمز عبور جدید <span class="req">*</span></label>
            <input type="password" id="password" name="password" required dir="ltr"
                   class="{{ $errors->has('password') ? 'is-invalid' : '' }}">
            <div class="hint">حداقل ۸ کاراکتر شامل حرف و رقم</div>
            @error('password')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="password_confirmation">تکرار رمز عبور <span class="req">*</span></label>
            <input type="password" id="password_confirmation" name="password_confirmation" required dir="ltr">
        </div>

        <button type="submit" class="btn btn-gold w-full">بازنشانی رمز</button>
    </form>
@endsection
