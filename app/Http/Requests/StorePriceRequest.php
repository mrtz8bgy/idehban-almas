<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('catalog.price.create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => to_en_digits(trim((string) $this->input('amount'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'plan_id'    => ['nullable', 'integer'],
            'amount'     => ['required', 'numeric', 'min:1000'],
            'note'       => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'مبلغ تعرفه الزامی است.',
            'amount.min'      => 'مبلغ تعرفه حداقل باید یک مقدار معنادار باشد.',
            'product_id.required' => 'انتخاب محصول الزامی است.',
        ];
    }
}
