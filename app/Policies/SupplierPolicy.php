<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('suppliers.view');
    }

    public function view(User $user, Supplier $supplier): bool
    {
        if (!$user->can('suppliers.view')) {
            return false;
        }

        return $this->belongsToAuthorizedRestaurant(
            $user,
            $supplier
        );
    }

    public function create(User $user): bool
    {
        return $user->can('suppliers.create')
            && (
                $user->hasRole('super_admin')
                || !is_null($user->restaurant_id)
            );
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->can('suppliers.update')
            && $this->belongsToAuthorizedRestaurant(
                $user,
                $supplier
            );
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->can('suppliers.delete')
            && $this->belongsToAuthorizedRestaurant(
                $user,
                $supplier
            );
    }

    private function belongsToAuthorizedRestaurant(
        User $user,
        Supplier $supplier
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->restaurant_id !== null
            && (int) $user->restaurant_id === (int) $supplier->restaurant_id;
    }
}
