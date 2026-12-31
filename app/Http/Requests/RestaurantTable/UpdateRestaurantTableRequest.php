<?php

namespace App\Http\Requests\RestaurantTable;

use App\Models\RestaurantTable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRestaurantTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $table = $this->route('restaurant_table')
            ?? $this->route('table');

        $tableId = $table instanceof RestaurantTable
            ? $table->id
            : $table;

        return [
            'branch_id' => [
                'required',
                'integer',
                'exists:branches,id',
            ],

            'table_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('restaurant_tables', 'table_number')
                    ->where('branch_id', $this->input('branch_id'))
                    ->ignore($tableId),
            ],

            'name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'capacity' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
            ],

            'floor' => [
                'nullable',
                'string',
                'max:100',
            ],

            'zone' => [
                'nullable',
                'string',
                'max:100',
            ],

            'status' => [
                'required',
                Rule::in([
                    'available',
                    'occupied',
                    'reserved',
                    'maintenance',
                ]),
            ],

            'is_active' => [
                'required',
                'boolean',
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
            'branch_id.required' => 'Please select a branch.',
            'table_number.unique' => 'This table number already exists in this branch.',
            'capacity.min' => 'Table capacity must be at least 1.',
            'status.in' => 'Invalid table status.',
        ];
    }
}
