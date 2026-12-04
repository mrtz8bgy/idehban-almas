<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSlideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('system.slider.manage');
    }

    public function rules(): array
    {
        return [
            'title'      => ['nullable', 'string', 'max:120'],
            'image'      => ['nullable', 'required_without:image_path', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_path' => ['nullable', 'string', 'max:300'],
            'sort'       => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active'  => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required_without' => 'تصویر اسلاید یا مسیر تصویر موجود الزامی است.',
            'image.image'            => 'فایل ارسالی باید تصویر باشد.',
            'image.mimes'            => 'فرمت تصویر باید jpg، jpeg، png یا webp باشد.',
            'image.max'              => 'حجم تصویر حداکثر ۲ مگابایت است.',
            'link'                   => [],
        ];
    }
}
