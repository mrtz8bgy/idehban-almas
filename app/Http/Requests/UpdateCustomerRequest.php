<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer && $this->user()->can('update', $customer);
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
        $customerId = $this->route('customer')->id;

        return [
            'type'                => ['required', 'in:individual,legal'],
            'display_name'        => ['required', 'string', 'max:150'],
            'national_id'         => ['nullable', 'string', 'max:20'],
            'economic_code'       => ['nullable', 'string', 'max:30'],
            'registration_number' => ['nullable', 'string', 'max:30'],
            'mobile'              => ['required', 'regex:/^09\d{9}$/', Rule::unique('customers', 'mobile')->ignore($customerId)],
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
            'status'              => ['required', 'in:active,inactive,blocked'],
            'description'         => ['nullable', 'string', 'max:1000'],
        ];
    }
}
