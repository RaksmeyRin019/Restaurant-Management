<?php

namespace App\Policies;

use App\Models\StockAdjustment;
use App\Models\User;

class StockAdjustmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock_adjustments.view');
    }

    public function view(User $user, StockAdjustment $adjustment): bool
    {
        return $user->can('stock_adjustments.view')
            && $this->hasBranchAccess($user, $adjustment);
    }

    public function create(User $user): bool
    {
        return $user->can('stock_adjustments.create');
    }

    public function update(User $user, StockAdjustment $adjustment): bool
    {
        return $user->can('stock_adjustments.update')
            && $adjustment->status === 'draft'
            && $this->hasBranchAccess($user, $adjustment);
    }

    public function delete(User $user, StockAdjustment $adjustment): bool
    {
        return $user->can('stock_adjustments.delete')
            && $adjustment->status === 'draft'
            && $this->hasBranchAccess($user, $adjustment);
    }

    public function approve(User $user, StockAdjustment $adjustment): bool
    {
        return $user->can('stock_adjustments.approve')
            && $adjustment->status === 'draft'
            && $this->hasBranchAccess($user, $adjustment);
    }

    private function hasBranchAccess(
        User $user,
        StockAdjustment $adjustment
    ): bool {
        $branch = $adjustment->warehouse?->branch;

        if (! $branch || $branch->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ((int) $user->restaurant_id !== (int) $branch->restaurant_id) {
            return false;
        }

        if ($user->hasRole('restaurant_admin')) {
            return true;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            return $user->branches()
                ->where('branches.id', $branch->id)
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->exists();
        }

        return false;
    }
}