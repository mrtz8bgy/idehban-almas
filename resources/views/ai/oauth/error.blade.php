@extends('layouts.auth')
@section('title', 'خطای اتصال')

@section('content')
    <h2 class="auth-title">امکان اتصال وجود ندارد</h2>
    <div class="toast dgr static"><x-icon name="alert"/><span>{{ $message }}</span></div>
    <p style="margin-top:14px"><a href="{{ route('admin.dashboard') }}" class="link">بازگشت به پنل</a></p>
@endsection
