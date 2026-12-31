<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;
use App\Models\Warehouse;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('warehouses.view');
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->can('warehouses.view')
            && $this->canAccessBranch($user, $warehouse->branch);
    }

    public function create(User $user, Branch $branch): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (!$user->can('warehouses.create')) {
            return false;
        }

        return $this->canAccessBranch($user, $branch);
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->can('warehouses.update')
            && $this->canAccessBranch($user, $warehouse->branch);
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->can('warehouses.delete')
            && $this->canAccessBranch($user, $warehouse->branch);
    }

    private function canAccessBranch(
        User $user,
        Branch $branch
    ): bool {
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
}
