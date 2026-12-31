<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;

class SupplierFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('suppliers.view') ?? false;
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
                'in:0,1',
            ],
        ];
    }
}
