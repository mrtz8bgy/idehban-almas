<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // هر کاربرِ واردشده پروفایل خودش را ویرایش می‌کند
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => to_en_digits($this->input('mobile')),
            'email'  => trim((string) $this->input('email')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'fullname' => ['required', 'string', 'max:100'],
            'mobile'   => ['required', 'regex:/^09\d{9}$/', Rule::unique('users', 'mobile')->ignore($userId)],
            'email'    => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($userId)],
            'avatar'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'address'  => ['nullable', 'string', 'max:500'],
            'city'     => ['nullable', 'string', 'max:60'],
        ];
    }
}
