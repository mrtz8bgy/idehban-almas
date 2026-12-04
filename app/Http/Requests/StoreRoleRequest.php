<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('org.role.create');
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/', 'unique:roles,name'],
            'title'       => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'نام سیستمی نقش فقط می‌تواند شامل حروف کوچک لاتین، عدد، زیرخط و خط تیره باشد.',
            'name.unique' => 'این نام سیستمی قبلاً استفاده شده است.',
        ];
    }
}
