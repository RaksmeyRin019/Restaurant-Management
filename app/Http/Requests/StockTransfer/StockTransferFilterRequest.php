<?php

namespace App\Http\Requests\StockTransfer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockTransferFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],

            'from_warehouse_id' => [
                'nullable', 'integer', 'exists:warehouses,id',
            ],

            'to_warehouse_id' => [
                'nullable', 'integer', 'exists:warehouses,id',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'draft',
                    'partially_shipped',
                    'in_transit',
                    'partially_received',
                    'completed',
                ]),
            ],

            'date_from' => ['nullable', 'date'],

            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],

            'per_page' => [
                'nullable', 'integer', 'min:5', 'max:100',
            ],
        ];
    }
}
