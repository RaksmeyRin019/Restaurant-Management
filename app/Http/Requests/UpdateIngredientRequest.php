<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && (
            $user->hasRole('super_admin') ||
            $user->can('ingredients.update')
        );
    }

    public function rules(): array
    {
        $ingredient = $this->route('ingredient');
        $ingredientId = $ingredient instanceof \App\Models\Ingredient
            ? $ingredient->id
            : $ingredient;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ingredients', 'name')
                    ->ignore($ingredientId),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'benefits' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Ingredient name is required.',
            'name.unique' => 'This ingredient name already exists.',
            'name.max' => 'Ingredient name cannot exceed 255 characters.',
            'description.string' => 'Description must be valid text.',
            'benefits.string' => 'Benefits must be valid text.',
        ];
    }
}
