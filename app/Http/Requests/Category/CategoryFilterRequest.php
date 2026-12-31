<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;

class CategoryFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('categories.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],
            'is_active' => [
                'nullable',
                'in:0,1',
            ],
            'parent_id' => [
                'nullable',
                'string',
                'max:20',
            ],
        ];
    }
}
