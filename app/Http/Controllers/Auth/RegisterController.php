<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'fullname' => $request->validated('fullname'),
            'mobile'   => $request->validated('mobile'),
            'email'    => $request->validated('email'),
            'password' => $request->validated('password'),
            'status'   => 'active',
            'cooperation_type' => 'none',
            'joined_at' => now(),
        ]);

        // نقش پیش‌فرض: مشتری (ساخت پرونده CRM در فاز ۲ انجام می‌شود)
        $customerRole = Role::where('name', 'customer')->first();
        if ($customerRole) {
            $user->roles()->sync([$customerRole->id]);
        }

        audit('auth.registered', 'system', $user, [], ['mobile' => $user->mobile]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')->with('success', 'ثبت‌نام انجام شد. خوش آمدید!');
    }
}
