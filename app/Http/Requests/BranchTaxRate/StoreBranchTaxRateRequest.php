<?php

namespace App\Http\Requests\BranchTaxRate;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBranchTaxRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('branch_tax_rates.create') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', true),
            'is_default' => $this->boolean('is_default', false),
        ]);
    }

    public function rules(): array
    {
        return [
            'branch_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'tax_rate_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],

            'is_default' => [
                'required',
                'boolean',
                Rule::in([true, false]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => 'Please select a branch.',
            'tax_rate_id.required' => 'Please select a tax rate.',
        ];
    }
}
