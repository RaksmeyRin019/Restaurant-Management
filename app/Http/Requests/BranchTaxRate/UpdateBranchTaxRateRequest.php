<?php

namespace App\Http\Requests\BranchTaxRate;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBranchTaxRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('branch_tax_rates.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'is_default' => $this->boolean('is_default'),
        ]);
    }

    public function rules(): array
    {
        return [
            'is_active' => [
                'required',
                'boolean',
            ],

            'is_default' => [
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'is_active.required' => 'Please select the assignment status.',
            'is_default.required' => 'Please select the default tax setting.',
        ];
    }
}
