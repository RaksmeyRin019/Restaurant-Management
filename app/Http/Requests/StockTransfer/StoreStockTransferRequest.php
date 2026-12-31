<?php

namespace App\Http\Requests\StockTransfer;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_warehouse_id' => [
                'required',
                'integer',
                'exists:warehouses,id',
            ],

            'to_warehouse_id' => [
                'required',
                'integer',
                'different:from_warehouse_id',
                'exists:warehouses,id',
            ],

            'transfer_number' => [
                'required',
                'string',
                'max:50',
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

            'items.*.requested_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:99999999999999.9999',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}