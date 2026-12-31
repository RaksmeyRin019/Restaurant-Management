<?php

namespace App\Http\Requests\Frontend\Cart;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => [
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
            'quantity.required' => 'Please enter a quantity.',
            'quantity.numeric' => 'Quantity must be a number.',
            'quantity.gt' => 'Quantity must be greater than zero.',
            'quantity.max' => 'Maximum quantity is 9999.',
        ];
    }
}
