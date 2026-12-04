<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('catalog.price.edit');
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
            'amount' => ['required', 'numeric', 'min:1000'],
            'note' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'مبلغ تعرفه الزامی است.',
            'amount.min' => 'مبلغ تعرفه حداقل باید یک مقدار معنادار باشد.',
            'image.image' => 'فایل ارسالی باید تصویر باشد.',
            'image.mimes' => 'فرمت تصویر باید jpg، jpeg، png یا webp باشد.',
            'image.max' => 'حجم تصویر حداکثر ۴ مگابایت است.',
        ];
    }
}
