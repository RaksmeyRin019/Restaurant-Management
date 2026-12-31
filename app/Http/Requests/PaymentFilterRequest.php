<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:191',
            ],
            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],
            'status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'processing',
                    'paid',
                    'failed',
                    'cancelled',
                    'partially_refunded',
                    'refunded',
                ]),
            ],
            'payment_method' => [
                'nullable',
                Rule::in([
                    'cash',
                    'aba_khqr',
                    'card',
                    'bank_transfer',
                    'other',
                ]),
            ],
            'date_from' => [
                'nullable',
                'date',
            ],
            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:5',
                'max:100',
            ],
        ];
    }
}
