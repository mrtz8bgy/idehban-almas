<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => to_en_digits($this->input('mobile')),
        ]);
    }

    public function rules(): array
    {
        return [
            'fullname' => ['required', 'string', 'max:100'],
            'mobile'   => ['required', 'regex:/^09\d{9}$/', 'unique:users,mobile'],
            'email'    => ['nullable', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/u', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex'    => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'mobile.unique'   => 'این شماره موبایل قبلاً ثبت شده است؛ وارد شوید.',
            'password.regex'  => 'رمز عبور باید حداقل ۸ کاراکتر و شامل حرف و رقم باشد.',
        ];
    }
}
