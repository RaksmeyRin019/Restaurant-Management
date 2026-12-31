<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RestaurantTablePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('restaurant-tables.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, RestaurantTable $restaurantTable): bool
    {
        return $user->hasRole('super_admin')
            || (
                $user->can('restaurant-tables.view')
                && $this->canAccessTableBranch($user, $restaurantTable)
            );
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('restaurant-tables.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, RestaurantTable $restaurantTable): bool
    {
        return $user->hasRole('super_admin')
            || (
                $user->can('restaurant-tables.update')
                && $this->canAccessTableBranch($user, $restaurantTable)
            );
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, RestaurantTable $restaurantTable): bool
    {
        return $user->hasRole('super_admin')
            || (
                $user->can('restaurant-tables.delete')
                && $this->canAccessTableBranch($user, $restaurantTable)
            );
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, RestaurantTable $restaurantTable): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, RestaurantTable $restaurantTable): bool
    {
        return false;
    }

    /**
     * Manage the QR code of a restaurant table.
     */
    public function manageQr(User $user, RestaurantTable $restaurantTable): bool
    {
        return $user->hasRole('super_admin')
            || (
                $user->can('restaurant-tables.manage-qr')
                && $this->canAccessTableBranch($user, $restaurantTable)
            );
    }

    /**
     * Check whether the user can access the table's branch.
     */
    private function canAccessTableBranch(
        User $user,
        RestaurantTable $restaurantTable
    ): bool {
        $branch = $restaurantTable->branch;

        if (!$branch) {
            return false;
        }

        // Restaurant administrators can access all branches
        // belonging to their own restaurant.
        if ($user->hasRole('restaurant_admin')) {
            return (int) $user->restaurant_id === (int) $branch->restaurant_id;
        }

        // Branch managers and staff can access assigned branches only.
        return $user->branches()
            ->where('branches.id', $branch->id)
            ->wherePivot('status', 'active')
            ->exists();
    }

    // Add this method inside RestaurantTablePolicy.

    public function createForBranch(User $user, Branch $branch): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (!$user->can('restaurant-tables.create')) {
            return false;
        }

        // Restaurant administrators can manage their own restaurant branches.
        if ($user->hasRole('restaurant_admin')) {
            return (int) $user->restaurant_id === (int) $branch->restaurant_id;
        }

        // Other users must have an active assignment to the branch.
        return $user->branches()
            ->where('branches.id', $branch->id)
            ->wherePivot('status', 'active')
            ->exists();
    }
}
