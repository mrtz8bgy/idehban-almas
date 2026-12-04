<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('sales.contract.create');
    }

    public function rules(): array
    {
        return [
            'order_id'      => ['required', 'integer', 'exists:orders,id'],
            'title'         => ['nullable', 'string', 'max:190'],
            'payment_terms' => ['nullable', 'string', 'max:2000'],
            'start_date'    => ['nullable', 'date'],
            'end_date'      => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'انتخاب سفارش الزامی است.',
            'end_date.after_or_equal' => 'تاریخ پایان باید بعد از تاریخ شروع باشد.',
        ];
    }
}
