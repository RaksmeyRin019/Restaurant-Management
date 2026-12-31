<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWarehouseRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (!$user->can('warehouses.create')) {
            return false;
        }

        $branchId = $this->input('branch_id');

        if (!$branchId) {
            return false;
        }

        $branch = \App\Models\Branch::query()
            ->find($branchId);

        if (!$branch) {
            return false;
        }

        if ($user->hasRole('restaurant_admin')) {
            return $user->restaurant_id === $branch->restaurant_id;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            return $branch->users()
                ->where('users.id', $user->id)
                ->wherePivot('status', 'active')
                ->exists();
        }

        return false;
    }


    public function rules(): array
    {
        return [
            'branch_id' => [
                'required',
                'integer',
                'exists:branches,id',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'warehouse_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('warehouses', 'warehouse_code')
                    ->where('branch_id', $this->input('branch_id')),
            ],

            'warehouse_type' => [
                'required',
                'string',
                'max:30',
                Rule::in([
                    'general',
                    'kitchen',
                    'freezer',
                    'dry_storage',
                    'beverage',
                ]),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_default' => [
                'sometimes',
                'boolean',
            ],

            'status' => [
                'required',
                'string',
                Rule::in([
                    'active',
                    'inactive',
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => 'Please select a branch.',
            'branch_id.exists' => 'The selected branch does not exist.',
            'name.required' => 'Warehouse name is required.',
            'warehouse_code.required' => 'Warehouse code is required.',
            'warehouse_code.unique' => 'This warehouse code already exists in this branch.',
            'warehouse_type.in' => 'Invalid warehouse type.',
            'status.in' => 'Invalid warehouse status.',
        ];
    }
}
