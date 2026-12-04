@extends('layouts.admin')
@section('title', 'کمپین جدید')

@section('content')
    <div class="page-h"><div><h1>افزودن کمپین</h1><p>کمپین فعال با کد کمپین در سفارش‌های سایت علامت‌خورده می‌شود</p></div></div>
    <div class="card" style="padding:20px">
        @include('admin.campaigns._form', ['action' => route('admin.campaigns.store'), 'campaign' => null])
    </div>
@endsection
