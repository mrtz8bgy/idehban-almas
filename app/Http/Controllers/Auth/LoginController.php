<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login'    => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        $identifier = to_en_digits(trim($data['login']));
        $isMobile = preg_match('/^09\d{9}$/', $identifier) === 1;

        // محدودسازی تلاش ناموفق — تعداد از تنظیمات سیستم (پیش‌فرض ۵)
        $maxAttempts = max(3, (int) setting('login_max_attempts', 5));
        $key = 'login:'.sha1(strtolower($identifier).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors(['login' => "به‌دلیل تلاش‌های ناموفق زیاد، ورود موقتاً مسدود شد. لطفاً {$seconds} ثانیه دیگر تلاش کنید."])
                ->onlyInput('login');
        }

        $user = $isMobile
            ? \App\Models\User::where('mobile', $identifier)->first()
            : \App\Models\User::where('email', $identifier)->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 120);

            return back()->withErrors(['login' => 'اطلاعات ورود نادرست است.'])->onlyInput('login');
        }

        if ($user->status !== 'active' || ($user->deleted_at !== null)) {
            return back()->withErrors(['login' => 'حساب شما غیرفعال یا مسدود است. با مدیر سامانه تماس بگیرید.'])->onlyInput('login');
        }

        RateLimiter::clear($key);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('admin.dashboard'))->with('success', 'خوش آمدید، '.$user->fullname);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'با موفقیت خارج شدید.');
    }
}
