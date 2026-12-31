<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRestaurantSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'default_currency' => [
                'required',
                Rule::in(['USD', 'KHR']),
            ],

            'timezone' => [
                'required',
                'timezone',
                'max:64',
            ],

            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Restaurant name is required.',
            'default_currency.in' => 'Only USD and KHR currencies are supported.',
            'timezone.timezone' => 'Please select a valid timezone.',
            'logo.image' => 'The restaurant logo must be an image.',
            'logo.max' => 'The restaurant logo must not exceed 2 MB.',
        ];
    }
}
