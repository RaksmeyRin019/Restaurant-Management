<?php

namespace App\Http\Requests\Frontend\Cart;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RemoveCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_id' => [
                'required',
                'integer',
                'min:1',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'item_id.required' => 'Cart item is required.',
            'item_id.integer' => 'Invalid cart item.',
            'item_id.min' => 'Invalid cart item.',
        ];
    }
}
