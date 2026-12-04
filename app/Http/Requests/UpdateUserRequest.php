<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('org.user.edit');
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
        $userId = $this->route('user')->id;

        return [
            'fullname'         => ['required', 'string', 'max:100'],
            'mobile'           => ['required', 'regex:/^09\d{9}$/', Rule::unique('users', 'mobile')->ignore($userId)],
            'email'            => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($userId)],
            'password'         => ['nullable', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/u'],
            'avatar'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'address'          => ['nullable', 'string', 'max:500'],
            'city'             => ['nullable', 'string', 'max:60'],
            'status'           => ['required', 'in:active,inactive,blocked'],
            'cooperation_type' => ['required', 'in:none,full_time,part_time,contractor'],
            'department_id'    => ['nullable', 'exists:departments,id'],
            'manager_id'       => ['nullable', 'exists:users,id', 'different:id'],
            'description'      => ['nullable', 'string', 'max:1000'],
            'joined_at'        => ['nullable', 'date'],
            'roles'            => ['nullable', 'array'],
            'roles.*'          => ['exists:roles,id'],
            'personnel_code'   => ['nullable', 'string', 'max:30'],
            'position_title'   => ['nullable', 'string', 'max:100'],
            'employment_type'  => ['nullable', 'in:full_time,part_time,contractor'],
            'hired_at'         => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex'   => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'mobile.unique'  => 'این شماره موبایل قبلاً ثبت شده است.',
            'password.regex' => 'رمز عبور باید حداقل ۸ کاراکتر و شامل حرف و رقم باشد.',
        ];
    }
}
