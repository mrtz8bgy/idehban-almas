<?php

namespace App\Http\Requests;

use App\Models\Contract;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('sales.payment.create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // ورودی فرم تومان است — برای ذخیره‌سازی به ریال تبدیل می‌شود
            'amount' => toman_to_rial(to_en_digits(trim((string) $this->input('amount')))),
        ]);
    }

    public function rules(): array
    {
        return [
            'order_id'         => ['nullable', 'integer', Rule::exists(Order::class, 'id')],
            'contract_id'      => ['nullable', 'integer', Rule::exists(Contract::class, 'id')],
            'installment_id'   => ['nullable', 'integer', Rule::exists('payment_installments', 'id')],
            'amount'           => ['required', 'numeric', 'min:1000'],
            'method'           => ['required', 'in:cash,bank_transfer,online,cheque'],
            'paid_at'          => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'note'             => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'مبلغ پرداخت الزامی است.',
            'amount.min'      => 'مبلغ پرداخت نامعتبر است.',
            'method.required' => 'روش پرداخت الزامی است.',
            'method.in'       => 'روش پرداخت انتخابی معتبر نیست.',
        ];
    }
}
