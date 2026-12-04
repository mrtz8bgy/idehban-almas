<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('crm.customer.create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => to_en_digits(trim((string) $this->input('mobile'))),
            'phone'  => to_en_digits(trim((string) $this->input('phone'))) ?: null,
            'email'  => trim((string) $this->input('email')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'type'                => ['required', 'in:individual,legal'],
            'display_name'        => ['required', 'string', 'max:150'],
            'national_id'         => ['nullable', 'string', 'max:20'],
            'economic_code'       => ['nullable', 'string', 'max:30'],
            'registration_number' => ['nullable', 'string', 'max:30'],
            'mobile'              => ['required', 'regex:/^09\d{9}$/', 'unique:customers,mobile'],
            'phone'               => ['nullable', 'string', 'max:20'],
            'email'               => ['nullable', 'email', 'max:190'],
            'website'             => ['nullable', 'string', 'max:190'],
            'business_field'      => ['nullable', 'string', 'max:100'],
            'city'                => ['nullable', 'string', 'max:60'],
            'address'             => ['nullable', 'string', 'max:500'],
            'socials'             => ['nullable', 'array'],
            'socials.*'           => ['nullable', 'string', 'max:190'],
            'acquisition_source'  => ['nullable', 'string', 'max:100'],
            'referrer_user_id'    => ['nullable', 'exists:users,id'],
            'owner_user_id'       => ['nullable', 'exists:users,id'],
            'status'              => ['required', 'in:active,inactive,blocked'],
            'description'         => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex'  => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'mobile.unique' => 'پرونده‌ای با این شماره موبایل از قبل وجود دارد (مشتری تکراری).',
        ];
    }
}
