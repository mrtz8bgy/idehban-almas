<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('withdrawal.request.create');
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
            'amount'    => ['required', 'numeric', 'min:1'],
            'bank_info' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'مبلغ برداشت الزامی است.',
            'amount.min'      => 'مبلغ برداشت نامعتبر است.',
        ];
    }
}
