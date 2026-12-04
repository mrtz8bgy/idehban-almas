<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobDescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('org.job_description.create');
    }

    public function rules(): array
    {
        return [
            'department_id' => ['required', 'exists:departments,id'],
            'role_id'       => ['nullable', 'exists:roles,id'],
            'title'         => ['required', 'string', 'max:150'],
            'body'          => ['required', 'string', 'max:5000'],
            'kpi_measure'   => ['nullable', 'string', 'max:300'],
            'schedule_note' => ['nullable', 'string', 'max:300'],
            'is_active'     => ['nullable', 'boolean'],
        ];
    }
}
