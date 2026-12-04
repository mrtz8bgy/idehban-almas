<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConsultRequest extends FormRequest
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
        ]);
    }

    public function rules(): array
    {
        return [
            'full_name'   => ['required', 'string', 'max:150'],
            'mobile'      => ['required', 'regex:/^09\d{9}$/'],
            'email'       => ['nullable', 'email', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
        ];
    }
}
