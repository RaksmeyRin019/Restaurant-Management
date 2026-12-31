<?php

namespace App\Http\Requests\Branch;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBranchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->hasRole('restaurant_admin')
            && $user->can('branches.update');
    }

    /**
     * Prepare input before validation.
     */
    protected function prepareForValidation(): void
    {
        $branch = $this->route('branch');

        if (!$branch instanceof \App\Models\Branch) {
            $branch = \App\Models\Branch::find($branch);
        }

        if ($branch) {
            $this->merge([
                'restaurant_id' => $branch->restaurant_id,
            ]);
        }
    }

    /**
     * Get validation rules.
     */
    public function rules(): array
    {
        $branch = $this->route('branch');

        $branchId = $branch instanceof \App\Models\Branch
            ? $branch->id
            : $branch;

        $restaurantId = $this->input('restaurant_id');

        return [
            'restaurant_id' => [
                'required',
                'integer',
                Rule::exists('restaurants', 'id'),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'branch_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('branches', 'branch_code')
                    ->where('restaurant_id', $restaurantId)
                    ->ignore($branchId),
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
                'max:255',
            ],

            'city' => [
                'nullable',
                'string',
                'max:255',
            ],

            'province' => [
                'nullable',
                'string',
                'max:255',
            ],

            'postal_code' => [
                'nullable',
                'string',
                'max:20',
            ],

            'timezone' => [
                'required',
                'timezone',
                'max:64',
            ],

            'status' => [
                'required',
                Rule::in(['active', 'inactive']),
            ],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'restaurant_id.required' => 'Restaurant is required.',
            'restaurant_id.exists' => 'The selected restaurant does not exist.',

            'name.required' => 'Branch name is required.',

            'branch_code.required' => 'Branch code is required.',
            'branch_code.unique' => 'This branch code already exists in this restaurant.',

            'email.email' => 'Please enter a valid email address.',

            'timezone.timezone' => 'Please select a valid timezone.',

            'status.in' => 'Invalid branch status.',
        ];
    }
}
