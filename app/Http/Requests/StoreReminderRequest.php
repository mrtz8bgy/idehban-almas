<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('crm.reminder.create');
    }

    public function rules(): array
    {
        return [
            'title'   => ['required', 'string', 'max:150'],
            'body'    => ['nullable', 'string', 'max:1000'],
            'due_at'  => ['required', 'date', 'after_or_equal:today'],
        ];
    }
}
