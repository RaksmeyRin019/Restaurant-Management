<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
                'max:999999999999.9999',
            ],

            'reason' => [
                'required',
                'string',
                'min:3',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Refund amount is required.',
            'amount.numeric' => 'Refund amount must be a valid number.',
            'amount.gt' => 'Refund amount must be greater than zero.',
            'amount.decimal' => 'Refund amount can have up to 4 decimal places.',
            'reason.required' => 'Refund reason is required.',
            'reason.min' => 'Refund reason must contain at least 3 characters.',
        ];
    }
}
