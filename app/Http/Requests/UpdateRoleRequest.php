<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('org.role.edit');
    }

    public function rules(): array
    {
        $role = $this->route('role');
        $nameRules = ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/', Rule::unique('roles', 'name')->ignore($role->id)];
        if ($role->is_system) {
            // نام سیستمی نقش‌های سیستمی قابل تغییر نیست
            array_unshift($nameRules, 'in:'.$role->name);
        }

        return [
            'name'        => $nameRules,
            'title'       => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ];
    }
}
