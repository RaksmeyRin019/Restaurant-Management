<?php

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;

class StockTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock_transfers.view');
    }

    public function view(User $user, StockTransfer $transfer): bool
    {
        return $user->can('stock_transfers.view')
            && $this->hasBranchAccess($user, $transfer);
    }

    public function create(User $user): bool
    {
        return $user->can('stock_transfers.create');
    }

    public function update(User $user, StockTransfer $transfer): bool
    {
        return $user->can('stock_transfers.update')
            && $transfer->status === 'draft'
            && $this->hasBranchAccess($user, $transfer);
    }

    public function delete(User $user, StockTransfer $transfer): bool
    {
        return $user->can('stock_transfers.delete')
            && $transfer->status === 'draft'
            && $this->hasBranchAccess($user, $transfer);
    }

    public function dispatch(User $user, StockTransfer $transfer): bool
    {
        return $user->can('stock_transfers.dispatch')
            && in_array($transfer->status, [
                'draft',
                'partially_shipped',
                'in_transit',
                'partially_received',
            ], true)
            && $this->hasBranchAccess($user, $transfer);
    }

    public function receive(User $user, StockTransfer $transfer): bool
    {
        return $user->can('stock_transfers.receive')
            && in_array($transfer->status, [
                'partially_shipped',
                'in_transit',
                'partially_received',
            ], true)
            && $this->hasBranchAccess($user, $transfer);
    }

    protected function hasBranchAccess(
        User $user,
        StockTransfer $transfer
    ): bool {
        $transfer->loadMissing([
            'fromWarehouse.branch',
            'toWarehouse.branch',
        ]);

        $fromBranch = $transfer->fromWarehouse?->branch;
        $toBranch = $transfer->toWarehouse?->branch;

        if (
            !$fromBranch ||
            !$toBranch ||
            $fromBranch->status !== 'active' ||
            $toBranch->status !== 'active'
        ) {
            return false;
        }

        if ($fromBranch->restaurant_id !== $toBranch->restaurant_id) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ((int) $user->restaurant_id !== (int) $fromBranch->restaurant_id) {
            return false;
        }

        if ($user->hasRole('restaurant_admin')) {
            return true;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            $assignedBranchIds = $user->branches()
                ->wherePivot('status', 'active')
                ->whereIn('branches.id', [
                    $fromBranch->id,
                    $toBranch->id,
                ])
                ->pluck('branches.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            // Both source and destination branches must be assigned.
            return in_array((int) $fromBranch->id, $assignedBranchIds, true)
                && in_array((int) $toBranch->id, $assignedBranchIds, true);
        }

        return false;
    }
}