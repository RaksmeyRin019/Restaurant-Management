<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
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
                'max:999999999999.9999',
            ],
            'payment_method' => [
                'required',
                Rule::in([
                    'aba_khqr',
                    'card',
                    'bank_transfer',
                    'other',
                ]),
            ],
            'currency' => [
                'nullable',
                'string',
                'size:3',
            ],
            'provider' => [
                'nullable',
                'string',
                'max:100',
            ],
            'payment_description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }
}
