<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('org.department.create');
    }

    public function rules(): array
    {
        return [
            'parent_id'  => ['nullable', 'exists:departments,id'],
            'title'      => ['required', 'string', 'max:100'],
            'code'       => ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:departments,code'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'is_active'  => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex'  => 'کد واحد فقط می‌تواند شامل حروف کوچک لاتین، عدد و زیرخط باشد.',
            'code.unique' => 'این کد قبلاً استفاده شده است.',
        ];
    }
}
