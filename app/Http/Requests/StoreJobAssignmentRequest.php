<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('org.job_description.assign');
    }

    public function rules(): array
    {
        return [
            'job_description_id' => ['required', 'exists:job_descriptions,id'],
            'user_id'            => ['required', 'exists:users,id'],
            'supervisor_id'      => ['nullable', 'exists:users,id', 'different:user_id'],
            'started_at'         => ['required', 'date'],
            'ended_at'           => ['nullable', 'date', 'after_or_equal:started_at'],
            'status'             => ['required', 'in:active,closed'],
        ];
    }

    public function messages(): array
    {
        return [
            'supervisor_id.different' => 'مدیر ناظر نمی‌تواند خودِ کارمند باشد.',
        ];
    }
}
