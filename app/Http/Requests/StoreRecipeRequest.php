<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('recipes.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],

            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'yield_quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'yield_unit_id' => [
                'required',
                'integer',
                'exists:units,id',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Please select a product.',
            'branch_id.exists' => 'The selected branch does not exist.',
            'name.required' => 'Recipe name is required.',
            'yield_quantity.gt' => 'Yield quantity must be greater than zero.',
            'yield_unit_id.required' => 'Please select a yield unit.',
        ];
    }
}
