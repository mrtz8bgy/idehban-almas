<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('org.department.edit');
    }

    public function rules(): array
    {
        $dept = $this->route('department');

        return [
            'parent_id'  => ['nullable', 'exists:departments,id', 'different:id'],
            'title'      => ['required', 'string', 'max:100'],
            'code'       => ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', Rule::unique('departments', 'code')->ignore($dept->id)],
            'manager_id' => ['nullable', 'exists:users,id'],
            'is_active'  => ['nullable', 'boolean'],
        ];
    }
}
