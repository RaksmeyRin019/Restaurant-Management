<?php

namespace App\Policies;

use App\Models\InventoryItem;
use App\Models\User;

class InventoryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory_items.view');
    }

    public function view(User $user, InventoryItem $inventoryItem): bool
    {
        return $this->belongsToRestaurant($user, $inventoryItem)
            && $user->can('inventory_items.view');
    }

    public function create(User $user): bool
    {
        return $user->can('inventory_items.create');
    }

    public function update(User $user, InventoryItem $inventoryItem): bool
    {
        return $this->belongsToRestaurant($user, $inventoryItem)
            && $user->can('inventory_items.update');
    }

    public function delete(User $user, InventoryItem $inventoryItem): bool
    {
        return $this->belongsToRestaurant($user, $inventoryItem)
            && $user->can('inventory_items.delete');
    }

    private function belongsToRestaurant(
        User $user,
        InventoryItem $inventoryItem
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->restaurant_id !== null
            && (int) $user->restaurant_id === (int) $inventoryItem->restaurant_id;
    }
}