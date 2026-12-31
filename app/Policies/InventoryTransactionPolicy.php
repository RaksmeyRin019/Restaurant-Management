<?php

namespace App\Policies;

use App\Models\InventoryTransaction;
use App\Models\User;

class InventoryTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory_transactions.view');
    }

    public function view(
        User $user,
        InventoryTransaction $inventoryTransaction
    ): bool {
        if (!$user->can('inventory_transactions.view')) {
            return false;
        }

        $branch = $inventoryTransaction->warehouse?->branch;

        if (!$branch || $branch->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (
            !$user->restaurant_id ||
            (int) $user->restaurant_id !== (int) $branch->restaurant_id
        ) {
            return false;
        }

        if ($user->hasRole('restaurant_admin')) {
            return true;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            return $user->branches()
                ->where('branches.id', $branch->id)
                ->where('branches.restaurant_id', $user->restaurant_id)
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->exists();
        }

        return false;
    }
}
