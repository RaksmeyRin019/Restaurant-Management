<?php

namespace App\Http\Requests\Frontend\Cart;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'variation_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999',
            ],

            'add_ons' => [
                'nullable',
                'array',
            ],

            'add_ons.*.add_on_id' => [
                'required',
                'integer',
                'distinct',
                'min:1',
            ],

            'add_ons.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Please select a product.',
            'quantity.required' => 'Please enter a quantity.',
            'quantity.gt' => 'Quantity must be greater than zero.',
            'add_ons.*.add_on_id.distinct' => 'Duplicate add-ons are not allowed.',
        ];
    }
}
