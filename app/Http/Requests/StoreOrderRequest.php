<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => [
                'required',
                'integer',
                'exists:branches,id',
            ],

            'order_type' => [
                'required',
                Rule::in(['dine_in', 'takeaway']),
            ],

            'action' => [
                'nullable',
                Rule::in(['draft', 'submit']),
            ],

            'warehouse_id' => [
                'nullable',
                'required_if:action,submit',
                'integer',
                'exists:warehouses,id',
            ],

            'restaurant_table_id' => [
                'nullable',
                'required_if:order_type,dine_in',
                'integer',
                'exists:restaurant_tables,id',
            ],

            'table_session_id' => [
                'nullable',
                'integer',
                'exists:table_sessions,id',
            ],

            'customer_name' => [
                'nullable',
                'string',
                'max:180',
            ],

            'customer_phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'currency' => [
                'nullable',
                'string',
                'size:3',
            ],

            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999.9999',
            ],

            // Tax is calculated server-side.
            // Never accept tax_amount from the frontend.

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],

            'items.*.variation_id' => [
                'nullable',
                'integer',
                'exists:product_variations,id',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999999.9999',
            ],

            'items.*.discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999.9999',
            ],

            // Item tax is also calculated server-side.

            'items.*.special_instructions' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'items.*.add_ons' => [
                'nullable',
                'array',
            ],

            'items.*.add_ons.*.add_on_id' => [
                'required',
                'integer',
                'exists:add_ons,id',
            ],

            'items.*.add_ons.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999999.9999',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' =>
                'Please select a branch.',

            'order_type.in' =>
                'Order type must be dine-in or takeaway.',

            'action.in' =>
                'Order action must be draft or submit.',

            'warehouse_id.required_if' =>
                'Please select a warehouse before submitting the order.',

            'restaurant_table_id.required_if' =>
                'Please select a table for dine-in orders.',

            'items.required' =>
                'Please add at least one product.',

            'items.min' =>
                'An order must contain at least one product.',

            'items.*.product_id.required' =>
                'Each order item must have a product.',

            'items.*.quantity.gt' =>
                'Product quantity must be greater than zero.',

            'items.*.add_ons.*.quantity.gt' =>
                'Add-on quantity must be greater than zero.',
        ];
    }
}
