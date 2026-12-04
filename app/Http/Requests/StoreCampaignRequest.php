<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('catalog.campaign.create') || $this->user()->can('catalog.campaign.edit');
    }

    public function rules(): array
    {
        $campaign = $this->route('campaign');

        return [
            'title'       => ['required', 'string', 'max:190'],
            'slug'        => ['required', 'string', 'max:80', 'regex:/^[a-z0-9\-]+$/', Rule::unique('campaigns', 'slug')->ignore($campaign?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'starts_at'   => ['nullable', 'date'],
            'ends_at'     => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'نام کمپین الزامی است.',
            'slug.required'  => 'کد کمپین (نامک لاتین) الزامی است.',
            'slug.unique'    => 'این کد کمپین قبلاً استفاده شده است.',
            'slug.regex'     => 'کد کمپین فقط حروف انگلیسی کوچک، عدد و خط تیره.',
            'ends_at.after_or_equal' => 'تاریخ پایان باید بعد از تاریخ شروع باشد.',
        ];
    }
}
