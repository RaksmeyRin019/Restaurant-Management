<?php

namespace App\Http\Requests\PurchaseReceipt;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchase_receipts.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'purchase_id' => [
                'required',
                'integer',
                'exists:purchases,id',
            ],

            'warehouse_id' => [
                'nullable',
                'integer',
                'exists:warehouses,id',
            ],

            'receipt_number' => [
                'required',
                'string',
                'max:50',
            ],

            'supplier_delivery_note' => [
                'nullable',
                'string',
                'max:100',
            ],

            'received_date' => [
                'required',
                'date',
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

            'items.*.purchase_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:purchase_items,id',
            ],

            'items.*.received_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
            ],

            'items.*.accepted_quantity' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,4',
            ],

            'items.*.rejected_quantity' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,4',
            ],

            'items.*.unit_cost' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,4',
            ],

            'items.*.rejection_reason' => [
                'nullable',
                'string',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Please add at least one purchase item.',
            'items.*.purchase_item_id.distinct' => 'Duplicate purchase items are not allowed.',
            'items.*.received_quantity.gt' => 'Received quantity must be greater than zero.',
        ];
    }
}
