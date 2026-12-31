<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reports.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'start_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],

            'branch_id' => [
                'nullable',
                'integer',
                'exists:branches,id',
            ],

            'top_products_limit' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'end_date.after_or_equal' =>
                'The end date must be on or after the start date.',

            'branch_id.exists' =>
                'The selected branch does not exist.',

            'top_products_limit.min' =>
                'The top products limit must be at least 1.',

            'top_products_limit.max' =>
                'The top products limit cannot exceed 100.',
        ];
    }
}
