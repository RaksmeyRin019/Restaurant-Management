<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->hasRole('super_admin')
        || auth()->user()?->can('unit_conversions.update')
        || false;
    }

    public function rules(): array
    {
        return [
            'from_unit_id' => [
                'required',
                'integer',
                'exists:units,id',
            ],

            'to_unit_id' => [
                'required',
                'integer',
                'different:from_unit_id',
                'exists:units,id',
            ],

            'conversion_factor' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999999.99999999',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'from_unit_id.required' => 'Please select the source unit.',
            'to_unit_id.required' => 'Please select the target unit.',
            'to_unit_id.different' => 'Source and target units must be different.',
            'conversion_factor.required' => 'Please enter a conversion factor.',
            'conversion_factor.gt' => 'Conversion factor must be greater than zero.',
        ];
    }
}
