<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductVariationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('product_variations.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'sku' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'price' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
            ],

            'cost_price' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
            ],

            'is_default' => [
                'sometimes',
                'boolean',
            ],

            'status' => [
                'sometimes',
                'required',
                'in:active,inactive',
            ],
        ];
    }
}
