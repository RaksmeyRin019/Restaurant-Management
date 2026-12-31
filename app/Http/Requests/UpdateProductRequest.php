<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('products.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:180',
            ],

            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'category_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('restaurant_id', $this->user()->restaurant_id)
                    ->whereNull('deleted_at'),
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'image' => [
                'sometimes',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'product_type' => [
                'sometimes',
                'required',
                'string',
                Rule::in([
                    'food',
                    'drink',
                    'retail',
                    'service',
                ]),
            ],

            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in([
                    'active',
                    'inactive',
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Product name is required.',
            'sku.required' => 'Product SKU is required.',
            'category_id.exists' => 'The selected category is invalid.',
            'image.image' => 'The uploaded file must be an image.',
            'image.max' => 'Image size cannot exceed 5MB.',
            'product_type.in' => 'Invalid product type.',
            'status.in' => 'Invalid product status.',
        ];
    }
}
