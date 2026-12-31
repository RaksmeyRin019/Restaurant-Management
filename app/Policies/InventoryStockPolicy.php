<?php

namespace App\Policies;

use App\Models\InventoryStock;
use App\Models\User;

class InventoryStockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory_stocks.view');
    }

    public function view(User $user, InventoryStock $inventoryStock): bool
    {
        if (!$user->can('inventory_stocks.view')) {
            return false;
        }

        $branch = $inventoryStock->warehouse?->branch;

        if (!$branch || $branch->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (
            !$user->restaurant_id ||
            (int) $branch->restaurant_id !== (int) $user->restaurant_id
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
