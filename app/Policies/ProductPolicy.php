<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.view');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->can('products.view')
            && $this->belongsToRestaurant($user, $product);
    }

    public function create(User $user): bool
    {
        return $user->can('products.create');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->can('products.update')
            && $this->belongsToRestaurant($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->can('products.delete')
            && $this->belongsToRestaurant($user, $product);
    }

    private function belongsToRestaurant(
        User $user,
        Product $product
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->restaurant_id === $product->restaurant_id;
    }
}
