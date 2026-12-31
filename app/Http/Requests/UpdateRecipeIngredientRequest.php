<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRecipeIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('recipe_ingredients.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'ingredient_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:ingredients,id',
            ],

            'quantity' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
            ],

            'unit_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:units,id',
            ],

            'wastage_percentage' => [
                'sometimes',
                'nullable',
                'numeric',
                'between:0,100',
            ],

            'notes' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'ingredient_id.required' => 'Please select an ingredient.',
            'quantity.gt' => 'Quantity must be greater than zero.',
            'unit_id.required' => 'Please select a unit.',
            'wastage_percentage.between' => 'Wastage must be between 0 and 100 percent.',
        ];
    }
}
