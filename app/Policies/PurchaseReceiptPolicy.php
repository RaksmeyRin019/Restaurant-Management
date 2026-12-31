<?php

namespace App\Policies;

use App\Models\PurchaseReceipt;
use App\Models\User;

class PurchaseReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('purchase_receipts.view');
    }

    public function view(User $user, PurchaseReceipt $receipt): bool
    {
        return $user->can('purchase_receipts.view')
            && $this->hasBranchAccess($user, $receipt);
    }

    public function create(User $user): bool
    {
        return $user->can('purchase_receipts.create');
    }

    public function update(User $user, PurchaseReceipt $receipt): bool
    {
        return $user->can('purchase_receipts.update')
            && $receipt->status === 'draft'
            && $this->hasBranchAccess($user, $receipt);
    }

    public function delete(User $user, PurchaseReceipt $receipt): bool
    {
        return $user->can('purchase_receipts.delete')
            && $receipt->status === 'draft'
            && $this->hasBranchAccess($user, $receipt);
    }

    public function complete(User $user, PurchaseReceipt $receipt): bool
    {
        return $user->can('purchase_receipts.complete')
            && $receipt->status === 'draft'
            && $this->hasBranchAccess($user, $receipt);
    }

    private function hasBranchAccess(
        User $user,
        PurchaseReceipt $receipt
    ): bool {
        $purchase = $receipt->purchase;

        if (!$purchase || !$purchase->branch) {
            return false;
        }

        if ($purchase->branch->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ((int) $user->restaurant_id !== (int) $purchase->restaurant_id) {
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