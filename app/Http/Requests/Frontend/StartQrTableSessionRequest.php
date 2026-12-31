<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StartQrTableSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'customer_phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'guest_count' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.max' =>
                'Customer name cannot exceed 150 characters.',

            'customer_phone.max' =>
                'Phone number cannot exceed 30 characters.',

            'guest_count.required' =>
                'Please enter the number of guests.',

            'guest_count.integer' =>
                'Guest count must be a whole number.',

            'guest_count.min' =>
                'At least one guest is required.',
        ];
    }
}
