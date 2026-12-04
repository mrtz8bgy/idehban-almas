<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');

        return $lead && $this->user()->can('update', $lead);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => to_en_digits(trim((string) $this->input('mobile'))),
            'expected_amount' => to_en_digits((string) $this->input('expected_amount')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'full_name'        => ['required', 'string', 'max:150'],
            'mobile'           => ['required', 'regex:/^09\d{9}$/'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'email'            => ['nullable', 'email', 'max:190'],
            'description'      => ['nullable', 'string', 'max:1000'],
            'source_id'        => ['nullable', 'exists:lead_sources,id'],
            'owner_user_id'    => ['nullable', 'exists:users,id'],
            'marketer_user_id' => ['nullable', 'exists:users,id'],
            'expected_amount'  => ['nullable', 'integer', 'min:0'],
            'probability'      => ['nullable', 'integer', 'min:0', 'max:100'],
            'follow_up_at'     => ['nullable', 'date'],
        ];
    }
}
