<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', setting('site_name', 'ایده‌بان الماس')) | {{ setting('site_tagline', 'سامانه جامع مدیریت کسب‌وکار') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/public.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/favicon.svg') }}">
</head>
<body class="public-body">

{{-- نوار بالا: وضعیت پشتیبانی + راه‌های تماس (از تنظیمات) + حساب کاربری --}}
<div class="pub-topbar">
    <div class="pub-container pub-topbar-in">
        <span class="live"><span class="dot"></span> پشتیبانی آنلاین</span>
        @if(setting('site_phone'))
            <a href="tel:{{ setting('site_phone') }}" class="hide-sm" dir="ltr">☎ {{ setting('site_phone') }}</a>
        @endif
        @if(setting('site_email'))
            <a href="mailto:{{ setting('site_email') }}" class="hide-sm">✉ {{ setting('site_email') }}</a>
        @endif
        <span class="grow"></span>
        @auth
            <a href="{{ route('admin.dashboard') }}" class="ghost">ورود به پنل</a>
        @endauth
        @guest
            <a href="{{ route('login') }}" class="ghost">ورود به پنل</a>
            <a href="{{ route('register') }}" class="cta">ثبت‌نام</a>
        @endguest
    </div>
</div>

{{-- هدر: منو راست، لوگو مرکز، اقدامات چپ --}}
<header class="pub-header">
    <div class="pub-container pub-header-in">
        <nav class="pub-nav" id="pub-nav">
            <a href="{{ route('public.home') }}" class="{{ request()->routeIs('public.home') ? 'on' : '' }}">صفحه اصلی</a>
            <a href="{{ route('public.products.index') }}" class="{{ request()->routeIs('public.products.*') ? 'on' : '' }}">محصولات و خدمات</a>
            <a href="{{ route('public.pricing') }}" class="{{ request()->routeIs('public.pricing') ? 'on' : '' }}">تعرفه‌ها</a>
            <a href="{{ route('public.about') }}" class="{{ request()->routeIs('public.about') ? 'on' : '' }}">همکاری با ما</a>
            <a href="{{ route('public.contact') }}" class="{{ request()->routeIs('public.contact') ? 'on' : '' }}">ارتباط با ما</a>
        </nav>
        <a href="{{ route('public.home') }}" class="pub-brand">
            <span class="pub-brand-row">
                <x-diamond-logo :size="42"/>
                <span><b>{{ setting('site_name', 'ایده‌بان الماس') }}</b><small class="block">IDEHBAN ALMAS</small></span>
            </span>
        </a>
        <div class="pub-actions" id="pub-actions">
            <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold">درخواست مشاوره</a>
            <button type="button" class="pub-burger" id="pub-nav-toggle" aria-label="منو">☰</button>
        </div>
    </div>
</header>

<main>
    @if(session('success'))
        <div class="pub-container" style="margin-top:16px">
            <div class="toast ok static"><x-icon name="check"/><span>{{ session('success') }}</span></div>
        </div>
    @endif
    @if(session('error'))
        <div class="pub-container" style="margin-top:16px">
            <div class="toast dgr static"><x-icon name="alert"/><span>{{ session('error') }}</span></div>
        </div>
    @endif

    @yield('content')
</main>

{{-- نوار CTA پایین --}}
<div class="cta-strip">
    <div class="pub-container cta-strip-in">
        <div class="msg">
            <x-icon name="chart"/>
            <span>با {{ setting('site_name', 'ایده‌بان الماس') }}، آینده کسب‌وکار خود را هوشمندانه بسازید…</span>
        </div>
        <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold">همین حالا شروع کنید</a>
    </div>
</div>

<footer class="pub-footer">
    <div class="pub-container pub-footer-in">
        <div>
            <a href="{{ route('public.home') }}" class="pub-brand">
                <span class="pub-brand-row">
                    <x-diamond-logo :size="36"/>
                    <span><b>{{ setting('site_name', 'ایده‌بان الماس') }}</b><small class="block">IDEHBAN ALMAS</small></span>
                </span>
            </a>
            <p class="pub-muted">راه‌اندازه‌ی راه‌حل‌های نوین وب و بازاریابی دیجیتال برای رشد کسب‌وکار شما</p>
        </div>
        <div class="pub-footer-col">
            <b>دسترسی سریع</b>
            <a href="{{ route('public.products.index') }}">محصولات و خدمات</a>
            <a href="{{ route('public.pricing') }}">تعرفه‌ها</a>
            <a href="{{ route('public.consult') }}">درخواست مشاوره</a>
        </div>
        <div class="pub-footer-col">
            <b>حساب کاربری</b>
            <a href="{{ route('login') }}">ورود به پنل</a>
            <a href="{{ route('register') }}">ثبت‌نام</a>
            @if(setting('site_phone'))<a href="tel:{{ setting('site_phone') }}" dir="ltr">☎ {{ setting('site_phone') }}</a>@endif
        </div>
    </div>
    <div class="pub-container pub-copy">© {{ to_fa(j_date(now(), 'Y')) }} — تمام حقوق برای {{ setting('site_name', 'ایده‌بان الماس') }} محفوظ است.</div>
</footer>

    @stack('scripts')
<script>
    document.getElementById('pub-nav-toggle')?.addEventListener('click', () => {
        document.getElementById('pub-nav')?.classList.toggle('open');
        document.getElementById('pub-actions')?.classList.toggle('open');
    });
</script>
</body>
</html>
