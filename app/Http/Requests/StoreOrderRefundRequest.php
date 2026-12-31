<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'refunds' => [
                'required',
                'array',
                'min:1',
            ],

            'refunds.*.payment_id' => [
                'required',
                'integer',
                'distinct',
            ],

            'refunds.*.amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
                'max:999999999999.9999',
            ],

            'refunds.*.reason' => [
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
            'refunds.required' => 'At least one refund is required.',
            'refunds.min' => 'At least one refund is required.',
            'refunds.*.payment_id.required' => 'Payment selection is required.',
            'refunds.*.payment_id.distinct' => 'A payment cannot appear more than once.',
            'refunds.*.amount.required' => 'Refund amount is required.',
            'refunds.*.amount.gt' => 'Refund amount must be greater than zero.',
            'refunds.*.reason.required' => 'Refund reason is required.',
        ];
    }
}
