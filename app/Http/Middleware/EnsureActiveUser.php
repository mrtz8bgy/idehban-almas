<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * کاربرانی که غیرفعال یا مسدود شده‌اند بلافاصله از سامانه خارج می‌شوند.
 */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            auth()->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'حساب شما غیرفعال یا مسدود شده است. با مدیر سامانه تماس بگیرید.');
        }

        return $next($request);
    }
}
