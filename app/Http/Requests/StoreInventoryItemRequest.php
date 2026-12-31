<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inventory_items.create') ?? false;
    }

    public function rules(): array
    {
        $user = $this->user();

        $restaurantId = $user?->hasRole('super_admin')
            ? session('selected_restaurant_id')
            : $user?->restaurant_id;

        return [
            'ingredient_id' => [
                'nullable',
                'required_without:product_variation_id',
                'prohibited_with:product_variation_id',
                'integer',
                Rule::exists('ingredients', 'id')
                    ->where('restaurant_id', $restaurantId),
            ],

            'product_variation_id' => [
                'nullable',
                'required_without:ingredient_id',
                'prohibited_with:ingredient_id',
                'integer',
                Rule::exists('product_variations', 'id'),
            ],

            'name' => [
                'required',
                'string',
                'max:180',
            ],

            'unit_id' => [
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
            'ingredient_id.required_without' =>
                'Please select an ingredient or product variation.',

            'ingredient_id.prohibited_with' =>
                'You cannot select an ingredient and product variation together.',

            'product_variation_id.required_without' =>
                'Please select an ingredient or product variation.',

            'product_variation_id.prohibited_with' =>
                'You cannot select an ingredient and product variation together.',
        ];
    }
}
