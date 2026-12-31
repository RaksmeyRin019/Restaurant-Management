<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('recipes.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'yield_quantity' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
            ],

            'yield_unit_id' => [
                'sometimes',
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
            'name.required' => 'Recipe name is required.',
            'yield_quantity.gt' => 'Yield quantity must be greater than zero.',
            'yield_unit_id.required' => 'Please select a yield unit.',
        ];
    }
}
