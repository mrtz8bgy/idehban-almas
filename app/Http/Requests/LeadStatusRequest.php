<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LeadStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');

        return $lead && $this->user()->can('update', $lead);
    }

    public function rules(): array
    {
        return [
            'status_id' => ['required', 'exists:lead_statuses,id'],
            'body'      => ['nullable', 'string', 'max:1000'],
        ];
    }
}
