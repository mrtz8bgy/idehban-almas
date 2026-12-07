<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // پشتیبانی از پروکسی محیط پیش‌نمایش — پیش‌فرض بدون تغییر ('*')؛
        // در محیط عملیاتی پشت Reverse Proxy، TRUSTED_PROXIES را به IP پروکسی محدود کنید (docs/20)
        $trustedProxies = env('TRUSTED_PROXIES', '*');
        $middleware->trustProxies(at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', (string) $trustedProxies)));
        // محدودسازی Host مجاز (اختیاری) — مثلاً TRUSTED_HOSTS=usecode.ir
        if ($trustedHosts = env('TRUSTED_HOSTS')) {
            $middleware->trustHosts(at: array_map('trim', explode(',', (string) $trustedHosts)), subdomains: false);
        }

        $middleware->alias([
            'active'     => EnsureActiveUser::class,
            'permission' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
