<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWarehouseRequest extends FormRequest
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

        if (!$user->can('warehouses.update')) {
            return false;
        }

        $warehouse = $this->route('warehouse');

        if (!$warehouse instanceof \App\Models\Warehouse) {
            $warehouse = \App\Models\Warehouse::query()
                ->find($warehouse);
        }

        if (!$warehouse) {
            return false;
        }

        $branch = $warehouse->branch;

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
        $warehouse = $this->route('warehouse');

        if (!$warehouse instanceof \App\Models\Warehouse) {
            $warehouse = \App\Models\Warehouse::query()
                ->findOrFail($warehouse);
        }

        $warehouseId = $warehouse->id;
        $branchId = $warehouse->branch_id;

        $warehouseId = $warehouse instanceof \App\Models\Warehouse
            ? $warehouse->id
            : $warehouse;

        $branchId = $warehouse instanceof \App\Models\Warehouse
            ? $warehouse->branch_id
            : $this->input('branch_id');

        return [
            'branch_id' => [
                'sometimes',
                'integer',
                'exists:branches,id',
                Rule::in([$branchId]),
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
                    ->where('branch_id', $branchId)
                    ->ignore($warehouseId),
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
            'branch_id.in' => 'Moving a warehouse to another branch is not allowed.',
            'warehouse_code.unique' => 'This warehouse code already exists in this branch.',
            'warehouse_type.in' => 'Invalid warehouse type.',
            'status.in' => 'Invalid warehouse status.',
        ];
    }
}
