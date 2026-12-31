<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderFilterRequest extends FormRequest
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
                'max:150',
            ],

            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],

            'status' => [
                'nullable',
                'string',
                'in:draft,pending,preparing,ready,completed,cancelled',
            ],

            'order_type' => [
                'nullable',
                'string',
                'in:dine_in,takeaway',
            ],

            'order_source' => [
                'nullable',
                'string',
                'in:pos,qr,website',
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
                'in:10,15,25,50,100',
            ],
        ];
    }
}
