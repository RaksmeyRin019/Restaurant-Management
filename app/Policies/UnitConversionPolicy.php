<?php

namespace App\Policies;

use App\Models\UnitConversion;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UnitConversionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('unit_conversions.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, UnitConversion $unitConversion): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('unit_conversions.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('unit_conversions.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, UnitConversion $unitConversion): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('unit_conversions.update');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, UnitConversion $unitConversion): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('unit_conversions.delete');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, UnitConversion $unitConversion): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, UnitConversion $unitConversion): bool
    {
        return false;
    }
}
