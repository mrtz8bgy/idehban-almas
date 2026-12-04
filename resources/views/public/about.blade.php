@extends('layouts.public')
@section('title', 'درباره ما')

@section('content')
    <div class="page-hero">
        <div class="pub-container">
            <h1>درباره <span class="gold">ایده‌بان الماس</span></h1>
            <p>{{ setting('site_tagline', 'همراه مطمئن شما در مسیر رشد و تحول دیجیتال') }}</p>
        </div>
    </div>

    <section class="section">
        <div class="pub-container detail-grid">
            <div class="detail-card">
                <h2>داستان ما</h2>
                <img class="detail-img" src="{{ asset('images/site/about-office.jpg') }}" alt="دفتر ایده‌بان الماس" loading="lazy">
                <p>
                    ایده‌بان الماس (Idehban Almas) با هدف ارائه راه‌حل‌های دیجیتال باکیفیت و قابل‌اعتماد برای کسب‌وکارهای ایرانی تأسیس شد.
                    مدیرعامل و بنیان‌گذار شرکت، <b>مرتضی بهنامی</b> است — بنیان‌گذار و مشاور فناوری کسب‌وکار.
                    ما باور داریم هر ایده، ارزش به‌دست‌آوردن را دارد — به همین دلیل پروژه‌ها را با قرارداد شفاف،
                    زمان‌بندی واقع‌بینانه و پشتیبانی واقعی اجرا می‌کنیم.
                </p>
                <h2 style="font-size:16px;margin-top:20px">حوزه فعالیت ما</h2>
                <ul class="feat-list" style="margin-top:10px">
                    <li>طراحی و توسعه وب‌سایت</li>
                    <li>طراحی فروشگاه اینترنتی</li>
                    <li>توسعه نرم‌افزارهای اختصاصی</li>
                    <li>سامانه‌های مدیریت کسب‌وکار</li>
                    <li>راه‌اندازی و پشتیبانی سرور</li>
                    <li>خدمات DevOps و امنیت</li>
                    <li>دیجیتال‌سازی کسب‌وکارها</li>
                </ul>
            </div>
            <div class="detail-card">
                <h2>ارزش‌های ما</h2>
                <ul class="feat-list" style="margin-top:10px">
                    <li>شفافیت در قیمت و قرارداد</li>
                    <li>تحویل به‌موقع با گزارش پیشرفت</li>
                    <li>پشتیبانی واقعی پس از تحویل</li>
                    <li>احترام به داده و حریم خصوصی مشتریان</li>
                </ul>
                <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold w-full" style="margin-top:16px">درخواست مشاوره رایگان</a>
            </div>
        </div>
    </section>
@endsection
