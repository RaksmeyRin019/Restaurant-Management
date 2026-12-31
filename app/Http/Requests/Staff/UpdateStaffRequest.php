<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.update') ?? false;
    }

    public function rules(): array
    {
        $restaurantId = $this->restaurantId();
        $staffId = (int) $this->route('staff');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staffId),
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],

            'role' => [
                'required',
                'string',
                Rule::in($this->allowedRoles()),
            ],

            'branch_ids' => [
                'nullable',
                'array',
                'required_unless:role,restaurant_admin',
                'min:1',
            ],

            'branch_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('branches', 'id')
                    ->where('restaurant_id', $restaurantId)
                    ->where('status', 'active'),
            ],

            'default_branch_id' => [
                'nullable',
                'integer',
                Rule::in($this->input('branch_ids', [])),
            ],

            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }

    private function restaurantId(): ?int
    {
        if ($this->user()?->hasRole('super_admin')) {
            return $this->session()->get('selected_restaurant_id');
        }

        return $this->user()?->restaurant_id;
    }

    private function allowedRoles(): array
    {
        if ($this->user()?->hasRole('super_admin')) {
            return [
                'restaurant_admin',
                'branch_manager',
                'staff',
            ];
        }

        return [
            'branch_manager',
            'staff',
        ];
    }
}
