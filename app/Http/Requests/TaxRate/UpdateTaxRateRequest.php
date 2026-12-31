<?php

namespace App\Http\Requests\TaxRate;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaxRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('tax_rates.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],

            'tax_type' => [
                'required',
                Rule::in(['percentage', 'fixed']),
            ],

            'tax_rate' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999999999.9999',
            ],

            'tax_calculation' => [
                'required',
                Rule::in(['inclusive', 'exclusive']),
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim($this->code)),
            ]);
        }
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Tax code may contain only letters, numbers, underscores, and hyphens.',
            'tax_rate.min' => 'Tax rate cannot be negative.',
        ];
    }
}
