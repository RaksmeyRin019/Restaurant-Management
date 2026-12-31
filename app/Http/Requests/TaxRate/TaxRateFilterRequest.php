<?php

namespace App\Http\Requests\TaxRate;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaxRateFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('tax_rates.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'is_active' => [
                'nullable',
                Rule::in(['0', '1']),
            ],

            'tax_type' => [
                'nullable',
                Rule::in(['percentage', 'fixed']),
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
