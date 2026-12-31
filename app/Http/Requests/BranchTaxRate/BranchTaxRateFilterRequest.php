<?php

namespace App\Http\Requests\BranchTaxRate;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BranchTaxRateFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('branch_tax_rates.view') ?? false;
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

            'is_default' => [
                'nullable',
                Rule::in(['0', '1']),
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
