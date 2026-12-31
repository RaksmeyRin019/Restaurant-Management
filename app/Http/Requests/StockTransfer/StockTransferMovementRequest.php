<?php

namespace App\Http\Requests\StockTransfer;

use Illuminate\Foundation\Http\FormRequest;

class StockTransferMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $quantityField = $this->routeIs('admin.stock-transfers.dispatch')
            ? 'shipped_quantity'
            : 'received_quantity';

        return [
            'items' => ['required', 'array', 'min:1'],

            'items.*.transfer_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:stock_transfer_items,id',
            ],

            "items.*.{$quantityField}" => [
                'required',
                'numeric',
                'gt:0',
                'max:99999999999999.9999',
            ],
        ];
    }
}
