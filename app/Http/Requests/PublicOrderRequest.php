<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * فرم عمومی ثبت سفارش — هیچ فیلد مبلغی پذیرفته نمی‌شود.
 */
class PublicOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => to_en_digits(trim((string) $this->input('mobile'))),
            'email'  => trim((string) $this->input('email')) ?: null,
            'ref'    => trim((string) $this->input('ref')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'full_name'   => ['required', 'string', 'max:150'],
            'mobile'      => ['required', 'regex:/^09\d{9}$/'],
            'email'       => ['nullable', 'email', 'max:190'],
            'city'        => ['nullable', 'string', 'max:60'],
            'plan_id'     => ['nullable', 'integer'],
            'description' => ['nullable', 'string', 'max:2000'],
            'ref'         => ['nullable', 'regex:/^[A-Za-z0-9\-]{3,30}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'ref.regex'    => 'کد معرف نامعتبر است.',
        ];
    }
}
