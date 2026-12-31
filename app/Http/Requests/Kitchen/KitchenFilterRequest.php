<?php

namespace App\Http\Requests\Kitchen;

use Illuminate\Foundation\Http\FormRequest;

class KitchenFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'status' => [
                'nullable',
                'in:pending,preparing,ready,served',
            ],
            'order_type' => [
                'nullable',
                'in:dine_in,takeaway,delivery',
            ],
            'order_source' => [
                'nullable',
                'in:pos,qr,online',
            ],
            'date_from' => ['nullable', 'date'],
            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],
            'search' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ];
    }
}
