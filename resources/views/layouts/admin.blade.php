<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'داشبورد') | {{ setting('site_name', config('app.name')) }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/favicon.svg') }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="dm"></div>
            <div class="brand-txt">
                <b>{{ setting('site_name', 'ایده‌بان الماس') }}</b>
                <small>{{ setting('site_tagline', 'سامانه جامع مدیریت کسب‌وکار') }}</small>
            </div>
        </div>
        <nav class="nav">
            @foreach(menu_items() as $group)
                @if($group['title'])
                    <div class="ng">{{ $group['title'] }}</div>
                @endif
                @foreach($group['items'] as $item)
                    <a href="{{ route($item['route']) }}"
                       class="ni {{ request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route'])) ? 'active' : '' }}">
                        <x-icon name="{{ $item['icon'] }}"/>
                        <span>{{ $item['title'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="sidebar-foot">
            <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="ni">
                <x-icon name="logout"/><span>خروج از حساب</span>
            </a>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                @csrf
            </form>
        </div>
    </aside>
    <div class="overlay" id="sidebar-overlay"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="burger" id="sidebar-toggle" aria-label="منو">
                <x-icon name="menu"/>
            </button>

            @if(auth()->user()->can('org.user.view'))
                <form action="{{ route('admin.search') }}" method="GET" class="search-form" role="search">
                    <input type="text" name="q" value="{{ request()->query('q') }}" placeholder="جست‌وجوی سراسری — کاربر…" aria-label="جست‌وجو">
                    <button type="submit" aria-label="جست‌وجو"><x-icon name="search"/></button>
                </form>
            @endif

            <div class="tb-sp"></div>

            <a href="{{ route('notifications.index') }}" class="bell" title="اعلان‌ها">
                <x-icon name="bell"/>
                @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                @if($unread > 0)<span class="bell-n">{{ to_fa($unread) }}</span>@endif
            </a>

            <div class="profile-menu" data-dropdown>
                <button type="button" class="avatar" data-dropdown-toggle aria-haspopup="true">
                    @php $av = auth()->user()->avatar_path; @endphp
                    @if($av)<img src="{{ asset('storage/'.$av) }}" alt="" class="avatar-img">@else{{ mb_substr(auth()->user()->fullname, 0, 1) }}@endif
                </button>
                <div class="dropdown" data-dropdown-panel>
                    <div class="dropdown-h">
                        <b>{{ auth()->user()->fullname }}</b>
                        <small>
                            @if(auth()->user()->isSuperAdmin()) مدیر کل
                            @else{{ auth()->user()->roles->pluck('title')->implode('، ') ?: 'بدون نقش' }}@endif
                        </small>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="dropdown-i"><x-icon name="user"/> پروفایل من</a>
                    <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="dropdown-i danger"><x-icon name="logout"/> خروج</a>
                </div>
            </div>
        </header>

        <nav class="crumb">
            @foreach(breadcrumb_items() as $i => $crumb)
                @if($i > 0)<span class="sep">‹</span>@endif
                @if(!empty($crumb['route']) && !$loop->last)
                    <a href="{{ route($crumb['route']) }}">{{ $crumb['title'] }}</a>
                @else
                    <b>{{ $crumb['title'] }}</b>
                @endif
            @endforeach
        </nav>

        <main class="content">
            @if(session('success'))
                <div class="toast ok" data-toast><x-icon name="check"/><span>{{ session('success') }}</span>
                    <button type="button" class="toast-x" data-toast-close aria-label="بستن"><x-icon name="x"/></button>
                </div>
            @endif
            @if(session('error'))
                <div class="toast dgr" data-toast><x-icon name="alert"/><span>{{ session('error') }}</span>
                    <button type="button" class="toast-x" data-toast-close aria-label="بستن"><x-icon name="x"/></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
