<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class CreateQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('sales.quotation.create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'valid_days' => to_en_digits(trim((string) $this->input('valid_days'))) ?: 7,
        ]);
    }

    public function rules(): array
    {
        return [
            'order_id'   => ['required', 'integer', 'exists:orders,id'],
            'valid_days' => ['required', 'integer', 'min:1', 'max:90'],
            'note'       => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'انتخاب سفارش الزامی است.',
            'valid_days.min'    => 'اعتبار پیش‌فاکتور حداقل یک روز است.',
            'valid_days.max'    => 'اعتبار پیش‌فاکتور حداکثر ۹۰ روز است.',
        ];
    }
}
