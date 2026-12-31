<?php

namespace App\Policies;

use App\Models\Purchase;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PurchasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('purchases.view');
    }

    public function view(User $user, Purchase $purchase): bool
    {
        return $this->hasBranchAccess($user, $purchase)
            && $user->can('purchases.view');
    }

    public function create(User $user): bool
    {
        return $user->can('purchases.create');
    }

    public function update(User $user, Purchase $purchase): bool
    {
        return $this->hasBranchAccess($user, $purchase)
            && $user->can('purchases.update')
            && $purchase->status === 'draft'
            && $purchase->receipts()->doesntExist()
            && ! $purchase->items()
                ->where('received_quantity', '>', 0)
                ->exists();
    }

    public function delete(User $user, Purchase $purchase): bool
    {
        return $this->hasBranchAccess($user, $purchase)
            && $user->can('purchases.delete')
            && $purchase->status === 'draft'
            && $purchase->receipts()->doesntExist()
            && ! $purchase->items()
                ->where('received_quantity', '>', 0)
                ->exists();
    }

    public function submit(User $user, Purchase $purchase): bool
    {
        return $this->hasBranchAccess($user, $purchase)
            && $user->can('purchases.submit')
            && $purchase->status === 'draft';
    }

    public function approve(User $user, Purchase $purchase): bool
    {
        return $this->hasBranchAccess($user, $purchase)
            && $user->can('purchases.approve')
            && $purchase->status === 'submitted';
    }

    public function returnForRevision(User $user, Purchase $purchase): bool
    {
        return $this->hasBranchAccess($user, $purchase)
            && $user->can('purchases.return')
            && $purchase->status === 'submitted';
    }

    public function cancel(User $user, Purchase $purchase): bool
    {
        return $this->hasBranchAccess($user, $purchase)
            && $user->can('purchases.cancel')
            && in_array(
                $purchase->status,
                ['draft', 'submitted', 'approved'],
                true
            )
            && $purchase->receipts()->doesntExist()
            && ! $purchase->items()
                ->where('received_quantity', '>', 0)
                ->exists();
    }

    private function hasBranchAccess(User $user, Purchase $purchase): bool
    {
        if (! $purchase->branch || $purchase->branch->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ($user->restaurant_id !== $purchase->restaurant_id) {
            return false;
        }

        if ($user->hasRole('restaurant_admin')) {
            return true;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            return $user->branches()
                ->where('branches.id', $purchase->branch_id)
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->exists();
        }

        return false;
    }
}