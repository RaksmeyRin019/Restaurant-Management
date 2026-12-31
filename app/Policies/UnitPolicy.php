<?php

namespace App\Policies;

use App\Models\Unit;
use App\Models\User;

class UnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('units.view');
    }

    public function view(User $user, Unit $unit): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('units.view');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('units.create');
    }

    public function update(User $user, Unit $unit): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('units.update');
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('units.delete');
    }
}
