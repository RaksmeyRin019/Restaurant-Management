<?php

namespace App\Http\Requests\Purchase;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchases.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'min:1'],
            'warehouse_id' => ['required', 'integer', 'min:1'],
            'supplier_id' => ['required', 'integer', 'min:1'],

            'purchase_number' => ['required', 'string', 'max:50'],
            'purchase_date' => ['required', 'date'],
            'expected_delivery_date' => [
                'nullable',
                'date',
                'after_or_equal:purchase_date',
            ],

            'currency' => ['required', 'in:USD,KHR'],
            'exchange_rate' => ['required', 'numeric', 'gt:0'],

            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_amount' => ['nullable', 'numeric', 'min:0'],

            'notes' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => [
                'required',
                'integer',
                'distinct',
                'min:1',
            ],
            'items.*.ordered_quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'items.*.unit_cost' => [
                'required',
                'numeric',
                'min:0',
            ],
            'items.*.discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'items.*.tax_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'items.*.notes' => ['nullable', 'string'],
        ];
    }
}