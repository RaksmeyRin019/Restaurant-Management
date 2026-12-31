<?php

namespace App\Policies;

use App\Models\KitchenOrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KitchenOrderItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('kitchen.view');
    }

    public function view(User $user, KitchenOrderItem $kitchenItem): bool
    {
        return $user->can('kitchen.view')
            && $this->hasBranchAccess($user, $kitchenItem);
    }

    public function updateStatus(
        User $user,
        KitchenOrderItem $kitchenItem
    ): bool {
        return $user->can('kitchen.update')
            && $this->hasBranchAccess($user, $kitchenItem);
    }

    public function assign(
        User $user,
        KitchenOrderItem $kitchenItem
    ): bool {
        return $user->can('kitchen.assign')
            && $this->hasBranchAccess($user, $kitchenItem);
    }

    public function updatePriority(
        User $user,
        KitchenOrderItem $kitchenItem
    ): bool {
        return $user->can('kitchen.update')
            && $this->hasBranchAccess($user, $kitchenItem);
    }

    public function updateNotes(
        User $user,
        KitchenOrderItem $kitchenItem
    ): bool {
        return $user->can('kitchen.update')
            && $this->hasBranchAccess($user, $kitchenItem);
    }

    private function hasBranchAccess(
        User $user,
        KitchenOrderItem $kitchenItem
    ): bool {
        $order = $kitchenItem->orderItem?->order;

        if (!$order) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ((int) $user->restaurant_id !== (int) $order->restaurant_id) {
            return false;
        }

        if ($user->hasRole('restaurant_admin')) {
            return true;
        }

        return DB::table('user_branches')
            ->where('user_id', $user->id)
            ->where('branch_id', $order->branch_id)
            ->where('status', 'active')
            ->exists();
    }
}