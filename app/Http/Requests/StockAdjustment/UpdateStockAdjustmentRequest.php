<?php

namespace App\Http\Requests\StockAdjustment;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => [
                'required',
                'integer',
                'exists:warehouses,id',
            ],

            'adjustment_number' => [
                'required',
                'string',
                'max:50',
            ],

            'reason' => [
                'nullable',
                'string',
                'max:100',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.inventory_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:inventory_items,id',
            ],

            'items.*.counted_quantity' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999999999.9999',
            ],

            'items.*.unit_cost' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999999999.9999',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}
