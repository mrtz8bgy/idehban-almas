<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'پنل مشتری') — ایده‌بان الماس</title>
    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    @yield('head')
</head>
<body>
    <aside class="sidebar portal-sidebar">
        <div class="side-logo">
            <x-diamond-logo :size="34"/>
            <div>
                <b>ایده‌بان الماس</b>
                <small>پنل مشتری</small>
            </div>
        </div>
        <nav class="side-nav">
            <a href="{{ route('portal.dashboard') }}" class="{{ request()->routeIs('portal.dashboard') ? 'on' : '' }}"><x-icon name="dashboard"/> داشبورد من</a>
            <a href="{{ route('portal.orders') }}" class="{{ request()->routeIs('portal.orders') ? 'on' : '' }}"><x-icon name="cart"/> سفارش‌های من</a>
            <a href="{{ route('portal.contracts') }}" class="{{ request()->routeIs('portal.contracts') ? 'on' : '' }}"><x-icon name="briefcase"/> قراردادهای من</a>
            <a href="{{ route('portal.payments') }}" class="{{ request()->routeIs('portal.payments') ? 'on' : '' }}"><x-icon name="wallet"/> پرداخت‌های من</a>
            <a href="{{ route('portal.tickets.index') }}" class="{{ request()->routeIs('portal.tickets.*') ? 'on' : '' }}"><x-icon name="chat"/> تیکت‌های پشتیبانی</a>
            <a href="{{ route('portal.requirements.index') }}" class="{{ request()->routeIs('portal.requirements.*') ? 'on' : '' }}"><x-icon name="target"/> نیازمندی‌های من</a>
            <a href="{{ route('portal.projects.index') }}" class="{{ request()->routeIs('portal.projects.*') ? 'on' : '' }}"><x-icon name="briefcase"/> پروژه من</a>
            <a href="{{ route('portal.profile') }}" class="{{ request()->routeIs('portal.profile') ? 'on' : '' }}"><x-icon name="user"/> پروفایل من</a>
        </nav>
        <div class="side-foot">
            <a href="{{ route('public.home') }}" target="_blank"><x-icon name="arrow-left"/> مشاهده سایت</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="linklike"><x-icon name="logout"/> خروج</button>
            </form>
        </div>
    </aside>

    <main class="main">
        @if(session('success'))
            <div class="toast ok show"><x-icon name="check"/> {{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="toast err show"><x-icon name="alert"/> {{ $errors->first() }}</div>
        @endif

        @hasSection('pagehead')
            @yield('pagehead')
        @endif

        @yield('content')
    </main>

    @yield('scripts')
</body>
</html>
