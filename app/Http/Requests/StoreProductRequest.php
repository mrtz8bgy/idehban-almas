<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('catalog.product.create');
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));
        $this->merge([
            'slug' => $slug !== '' ? $slug : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'category_id'        => ['nullable', 'integer', 'exists:product_categories,id'],
            'name'               => ['required', 'string', 'max:190'],
            'slug'               => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9\-]+$/', Rule::unique('products', 'slug')],
            'summary'            => ['nullable', 'string', 'max:500'],
            'description'        => ['nullable', 'string', 'max:10000'],
            'execution_time_note'=> ['nullable', 'string', 'max:190'],
            'support_terms'      => ['nullable', 'string', 'max:190'],
            'image'              => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_published'       => ['required', 'boolean'],
            'sort'               => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'نام محصول الزامی است.',
            'slug.unique'   => 'این نامک قبلاً استفاده شده است.',
            'slug.regex'    => 'نامک فقط می‌تواند شامل حروف انگلیسی کوچک، عدد و خط تیره باشد.',
            'is_published.required' => 'وضعیت انتشار الزامی است.',
        ];
    }
}
