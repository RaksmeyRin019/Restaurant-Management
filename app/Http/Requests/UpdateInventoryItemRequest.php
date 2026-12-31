<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inventory_items.update') ?? false;
    }

    public function rules(): array
    {
        $sourceFieldsProvided =
            $this->exists('ingredient_id')
            || $this->exists('product_variation_id');

        return [
            'ingredient_id' => [
                'sometimes',
                'nullable',
                Rule::requiredIf(
                    fn () => $sourceFieldsProvided
                        && !$this->filled('product_variation_id')
                ),
                'prohibited_with:product_variation_id',
                'integer',
                Rule::exists('ingredients', 'id'),
            ],

            'product_variation_id' => [
                'sometimes',
                'nullable',
                Rule::requiredIf(
                    fn () => $sourceFieldsProvided
                        && !$this->filled('ingredient_id')
                ),
                'prohibited_with:ingredient_id',
                'integer',
                Rule::exists('product_variations', 'id'),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:180',
            ],

            'unit_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('units', 'id')
                    ->where('is_active', true),
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'ingredient_id.required' =>
                'Please select an ingredient or product variation.',

            'ingredient_id.prohibited_with' =>
                'You cannot select an ingredient and product variation together.',

            'product_variation_id.required' =>
                'Please select an ingredient or product variation.',

            'product_variation_id.prohibited_with' =>
                'You cannot select an ingredient and product variation together.',
        ];
    }
}
