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

{{-- نوار بالا: حساب کاربری + راه‌های تماس (از تنظیمات) + وضعیت پشتیبانی --}}
<div class="pub-topbar">
    <div class="pub-container pub-topbar-in">
        @guest
            <a href="{{ route('login') }}" class="ghost">ورود به پنل</a>
            <a href="{{ route('register') }}" class="cta">ثبت نام</a>
        @endguest
        @auth
            <a href="{{ route('admin.dashboard') }}" class="cta">پنل مدیریت</a>
        @endauth
        @if(setting('site_email'))
            <a href="mailto:{{ setting('site_email') }}" class="hide-sm">✉ {{ setting('site_email') }}</a>
        @endif
        @if(setting('site_phone'))
            <a href="tel:{{ setting('site_phone') }}" class="hide-sm" dir="ltr">☎ {{ setting('site_phone') }}</a>
        @endif
        <span class="grow"></span>
        <span class="live"><span class="dot"></span> پشتیبانی آنلاین</span>
    </div>
</div>

{{-- هدر: منو راست، لوگو مرکز، اقدامات چپ --}}
<header class="pub-header">
    <div class="pub-container pub-header-in">
        <nav class="pub-nav" id="pub-nav">
            <a href="{{ route('public.home') }}" class="{{ request()->routeIs('public.home') ? 'on' : '' }}">صفحه اصلی</a>
            <div class="pub-dd {{ request()->routeIs('public.products.*') || request()->routeIs('public.pricing') ? 'on' : '' }}">
                <a href="{{ route('public.products.index') }}" class="{{ request()->routeIs('public.products.*') ? 'on' : '' }}">محصولات و خدمات <span class="car">▾</span></a>
                <div class="pub-dd-menu">
                    <a href="{{ route('public.products.index') }}">همه محصولات</a>
                    <a href="{{ route('public.pricing') }}">تعرفه‌ها</a>
                    <a href="{{ route('public.consult') }}">درخواست مشاوره</a>
                </div>
            </div>
            <a href="{{ route('public.about') }}" class="{{ request()->routeIs('public.about') ? 'on' : '' }}">همکاری با ما</a>
            <a href="{{ route('public.consult') }}" class="{{ request()->routeIs('public.consult') ? 'on' : '' }}">پشتیبانی</a>
            <a href="{{ route('public.contact') }}" class="{{ request()->routeIs('public.contact') ? 'on' : '' }}">ارتباط با ما</a>
            @guest
                <a class="pub-mobile-auth" href="{{ route('login') }}">ورود به پنل</a>
                <a class="pub-mobile-auth" href="{{ route('register') }}">ثبت نام</a>
            @endguest
            @auth
                <a class="pub-mobile-auth" href="{{ route('admin.dashboard') }}">پنل مدیریت</a>
            @endauth
        </nav>
        <a href="{{ route('public.home') }}" class="pub-brand">
            <span class="pub-brand-row">
                <x-diamond-logo :size="42"/>
                <span><b>{{ setting('site_name', 'ایده‌بان الماس') }}</b><small class="block">IDEHBAN ALMAS</small></span>
            </span>
        </a>
        <div class="pub-actions" id="pub-actions">
            @guest
                <a href="{{ route('login') }}" class="pub-ghost-btn"><x-icon name="user"/> ورود به پنل</a>
                <a href="{{ route('register') }}" class="pub-btn pub-btn-gold"><x-icon name="user"/> ثبت نام</a>
            @endguest
            @auth
                <a href="{{ route('admin.dashboard') }}" class="pub-btn pub-btn-gold"><x-icon name="user"/> پنل مدیریت</a>
            @endauth
            <button type="button" class="pub-burger" id="pub-nav-toggle" aria-label="منو" aria-controls="pub-nav" aria-expanded="false">☰</button>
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

{{-- نوار CTA پایین (طبق قالب مصوب) --}}
<div class="cta-strip">
    <div class="pub-container cta-strip-in">
        <a href="{{ route('public.consult') }}" class="pub-btn pub-btn-gold">همین حالا شروع کنید</a>
        <div class="msg">
            <span>با {{ setting('site_name', 'ایده‌بان الماس') }}، آینده کسب‌وکار خود را هوشمندانه بسازید…</span>
            <x-icon name="chart"/>
        </div>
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

<nav class="mobile-bottom-nav" aria-label="دسترسی سریع موبایل">
    <a href="{{ route('public.home') }}" @class(['mobile-bottom-nav-item', 'on' => request()->routeIs('public.home')]) @if(request()->routeIs('public.home')) aria-current="page" @endif>
        <x-icon name="home"/>
        <span>خانه</span>
    </a>
    <a href="{{ route('public.products.index') }}" @class(['mobile-bottom-nav-item', 'on' => request()->routeIs('public.products.*')]) @if(request()->routeIs('public.products.*')) aria-current="page" @endif>
        <x-icon name="box"/>
        <span>محصولات</span>
    </a>
    <a href="{{ route('public.pricing') }}" @class(['mobile-bottom-nav-item', 'on' => request()->routeIs('public.pricing')]) @if(request()->routeIs('public.pricing')) aria-current="page" @endif>
        <x-icon name="wallet"/>
        <span>تعرفه</span>
    </a>
    <a href="{{ route('public.consult') }}" @class(['mobile-bottom-nav-item', 'on' => request()->routeIs('public.consult')]) @if(request()->routeIs('public.consult')) aria-current="page" @endif>
        <x-icon name="chat"/>
        <span>مشاوره</span>
    </a>
    <a href="{{ route('public.contact') }}" @class(['mobile-bottom-nav-item', 'on' => request()->routeIs('public.contact')]) @if(request()->routeIs('public.contact')) aria-current="page" @endif>
        <x-icon name="phone"/>
        <span>تماس</span>
    </a>
    @auth
        <a href="{{ route('admin.dashboard') }}" @class(['mobile-bottom-nav-item', 'on' => request()->routeIs('admin.*')]) @if(request()->routeIs('admin.*')) aria-current="page" @endif>
            <x-icon name="user"/>
            <span>حساب</span>
        </a>
    @else
        <a href="{{ route('login') }}" @class(['mobile-bottom-nav-item', 'on' => request()->routeIs('login', 'register')]) @if(request()->routeIs('login', 'register')) aria-current="page" @endif>
            <x-icon name="user"/>
            <span>ورود</span>
        </a>
    @endauth
</nav>

    @if(config('idehban-ai.enabled') && config('idehban-ai.chatbot_enabled') && app(\App\AI\Chatbot\ChatbotService::class)->isAvailable())
        @include('ai.chatbot.widget')
    @endif
    @stack('scripts')
<script>
    document.getElementById('pub-nav-toggle')?.addEventListener('click', () => {
        const nav = document.getElementById('pub-nav');
        const toggle = document.getElementById('pub-nav-toggle');
        const isOpen = nav?.classList.toggle('open') ?? false;
        toggle?.setAttribute('aria-expanded', String(isOpen));
    });
</script>
</body>
</html>
