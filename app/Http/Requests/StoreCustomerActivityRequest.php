<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer && $this->user()->can('view', $customer);
    }

    public function rules(): array
    {
        return [
            'type'              => ['required', 'in:call,meeting,sms,email,note'],
            'title'             => ['required', 'string', 'max:150'],
            'body'              => ['nullable', 'string', 'max:2000'],
            'outcome'           => ['nullable', 'string', 'max:200'],
            'occurred_at'       => ['required', 'date', 'before_or_equal:now'],
            'next_follow_up_at' => ['nullable', 'date', 'after:occurred_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'occurred_at.before_or_equal' => 'زمان انجام فعالیت نمی‌تواند در آینده باشد.',
            'next_follow_up_at.after'     => 'زمان پیگیری بعدی باید بعد از زمان انجام فعالیت باشد.',
        ];
    }
}
