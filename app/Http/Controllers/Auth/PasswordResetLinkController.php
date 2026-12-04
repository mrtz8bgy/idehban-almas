<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function show(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // با درایور mail=log در محیط توسعه، لینک بازنشانی در storage/logs ثبت می‌شود
        $status = Password::sendResetLink(['email' => $request->input('email')]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'لینک بازنشانی رمز عبور ارسال شد (در محیط توسعه به لاگ ایمیل ارسال می‌شود).');
        }

        return back()->withErrors(['email' => 'کاربری با این ایمیل یافت نشد.']);
    }
}
