<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('orders.view');
    }

    public function view(User $user, Order $order): bool
    {
        if (!$user->hasRole('super_admin') && !$user->can('orders.view')) {
            return false;
        }

        return $this->canAccessOrder($user, $order);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('orders.create');
    }

    public function update(User $user, Order $order): bool
    {
        if ($order->status !== 'draft') {
            return false;
        }

        if (!$user->hasRole('super_admin') && !$user->can('orders.update')) {
            return false;
        }

        return $this->canAccessOrder($user, $order);
    }

    public function delete(User $user, Order $order): bool
    {
        if ($order->status !== 'draft') {
            return false;
        }

        if (!$user->hasRole('super_admin') && !$user->can('orders.delete')) {
            return false;
        }

        return $this->canAccessOrder($user, $order);
    }

    public function submitToKitchen(User $user, Order $order): bool
    {
        if ($order->status !== 'draft') {
            return false;
        }

        if (!$user->hasRole('super_admin') && !$user->can('orders.submit')) {
            return false;
        }

        return $this->canAccessOrder($user, $order);
    }

    public function cancel(User $user, Order $order): bool
    {
        if ($order->status !== 'pending') {
            return false;
        }

        if (!$user->hasRole('super_admin') && !$user->can('orders.cancel')) {
            return false;
        }

        return $this->canAccessOrder($user, $order);
    }

    public function createForRestaurant(
        User $user,
        int $restaurantId
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->hasRole('restaurant_admin')
            && (int) $user->restaurant_id === $restaurantId
            && $user->can('orders.create');
    }

    private function canAccessOrder(
        User $user,
        Order $order
    ): bool {
        $branch = $order->branch;

        if (!$branch || $branch->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (
            !$user->restaurant_id
            || (int) $branch->restaurant_id !== (int) $user->restaurant_id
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