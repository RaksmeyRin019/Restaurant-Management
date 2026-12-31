<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => [
                'required',
                'string',
                'max:150',
            ],

            'customer_phone' => [
                'required',
                'string',
                'max:30',
            ],

            'order_type' => ['required', Rule::in(['takeaway'])],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' =>
                'Please enter your name.',

            'customer_phone.required' =>
                'Please enter your phone number.',

            'order_type.required' =>
                'Please select an order type.',

            'order_type.in' =>
                'Please select a valid order type.',
        ];
    }
}
