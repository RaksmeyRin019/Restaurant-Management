<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductVariationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('product_variations.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'sku' => [
                'nullable',
                'string',
                'max:100',
            ],

            'price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'cost_price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'is_default' => [
                'sometimes',
                'boolean',
            ],

            'status' => [
                'required',
                'in:active,inactive',
            ],
        ];
    }
}
