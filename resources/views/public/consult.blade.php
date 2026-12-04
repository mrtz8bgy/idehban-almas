@extends('layouts.public')
@section('title', 'درخواست مشاوره')

@section('content')
    <div class="page-hero">
        <div class="pub-container">
            <h1>درخواست <span class="gold">مشاوره رایگان</span></h1>
            <p>نیاز خود را بنویسید؛ بهترین راه‌حل را پیشنهاد می‌دهیم.</p>
        </div>
    </div>

    <section class="section">
        <div class="pub-container">
            <form method="POST" action="{{ route('public.consult.store') }}" class="pub-form" style="margin:0 auto">
                @csrf
                <input type="hidden" name="ref" value="{{ $ref }}">
                <div class="form-row">
                    <div class="fg">
                        <label for="full_name">نام و نام خانوادگی <span class="req">*</span></label>
                        <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required>
                        @error('full_name')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="fg">
                        <label for="mobile">شماره موبایل <span class="req">*</span></label>
                        <input type="text" id="mobile" name="mobile" value="{{ old('mobile') }}" dir="ltr" placeholder="09xxxxxxxxx" required>
                        @error('mobile')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="fg">
                    <label for="email">ایمیل <small>(اختیاری)</small></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" dir="ltr">
                </div>
                <div class="fg">
                    <label for="description">شرح نیاز یا سؤال شما <small>(اختیاری)</small></label>
                    <textarea id="description" name="description" rows="4">{{ old('description') }}</textarea>
                </div>
                <button type="submit" class="pub-btn pub-btn-gold pub-btn-lg w-full" style="margin-top:8px">ارسال درخواست مشاوره</button>
            </form>
        </div>
    </section>
@endsection
