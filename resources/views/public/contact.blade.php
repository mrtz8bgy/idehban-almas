@extends('layouts.public')
@section('title', 'تماس با ما')

@section('content')
    <div class="page-hero">
        <div class="pub-container">
            <h1>تماس با <span class="gold">ما</span></h1>
            <p>برای رشد کسب‌وکار خود با ما در ارتباط باشید.</p>
        </div>
    </div>

    <section class="section">
        <div class="pub-container">
            <img class="detail-img" src="{{ asset('images/site/hero-bg.jpg') }}" alt="ایده‌بان الماس" loading="lazy" style="max-width:680px;margin:0 auto 18px">
            <div class="detail-grid">
            <div class="detail-card">
                <h2>اطلاعات تماس</h2>
                <ul class="feat-list">
                    <li>📍 نشانی: تهران — (نشانی دفتر طبق تنظیمات شرکت به‌روزرسانی می‌شود)</li>
                    <li dir="ltr" style="text-align:left">☎ ۰۲۱-۰۰۰۰۰۰۰۰</li>
                    <li>✉ info@idehban-almas.example</li>
                    <li>🕘 شنبه تا چهارشنبه، ۹ تا ۱۸</li>
                </ul>
                <h2 style="font-size:16px;margin-top:20px">پاسخ سریع‌تر می‌خواهید؟</h2>
                <p style="margin-top:6px">فرم درخواست مشاوره را تکمیل کنید تا کارشناس مربوطه با شما تماس بگیرد.</p>
                <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold" style="margin-top:12px">درخواست مشاوره</a>
            </div>
            <div class="detail-card">
                <h2>راه‌های دیگر</h2>
                <ul class="feat-list">
                    <li>مشاهده محصولات و تعرفه‌ها در سایت</li>
                    <li>ثبت سفارش آنلاین بدون تماس تلفنی</li>
                    <li>پنل مشتری برای پیگیری پروژه و پشتیبانی</li>
                </ul>
                <div style="display:flex;gap:10px;margin-top:16px;flex-wrap:wrap">
                    <a href="{{ route('public.products.index') }}" class="pub-btn pub-btn-sec">محصولات</a>
                    <a href="{{ route('public.pricing') }}" class="pub-btn pub-btn-sec">تعرفه‌ها</a>
                </div>
            </div>
        </div>
    </div>
    </section>
@endsection
