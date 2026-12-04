<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ورود') | {{ setting('site_name', config('app.name')) }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="auth-body">
    <div class="auth-wrap">
        <div class="auth-brand">
            <div class="dm big"></div>
            <h1>{{ setting('site_name', 'ایده‌بان الماس') }}</h1>
            <p>{{ setting('site_tagline', 'سامانه جامع مدیریت کسب‌وکار') }}</p>
        </div>

        <div class="auth-card">
            @if(session('success'))
                <div class="toast ok static"><x-icon name="check"/><span>{{ session('success') }}</span></div>
            @endif
            @if(session('error'))
                <div class="toast dgr static"><x-icon name="alert"/><span>{{ session('error') }}</span></div>
            @endif

            @yield('content')
        </div>

        <p class="auth-foot">© {{ to_fa(j_date(now(), 'Y')) }} — {{ setting('site_name', 'ایده‌بان الماس') }}</p>
    </div>
    <script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
