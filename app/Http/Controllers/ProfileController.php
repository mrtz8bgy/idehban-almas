<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Services\Org\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(protected UserService $users) {}

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user()->load('roles', 'department'),
        ]);
    }

    public function update(ProfileUpdateRequest $request, UserService $userService): RedirectResponse
    {
        $userService->updateProfile(
            $request->user(),
            $request->validated(),
            $request->file('avatar'),
        );

        return back()->with('success', 'پروفایل به‌روزرسانی شد.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->users->changePassword($request->user(), $request->validated('password'));

        return back()->with('success', 'رمز عبور با موفقیت تغییر کرد.');
    }
}
