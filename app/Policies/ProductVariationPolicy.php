<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;

class ProductVariationPolicy
{
    public function viewAny(User $user, Product $product): bool
    {
        return $this->canAccessProduct($user, $product)
            && $user->can('product_variations.view');
    }

    public function view(User $user, ProductVariation $variation): bool
    {
        return $this->canAccessVariation($user, $variation)
            && $user->can('product_variations.view');
    }

    public function create(User $user, Product $product): bool
    {
        return $this->canAccessProduct($user, $product)
            && $user->can('product_variations.create');
    }

    public function update(User $user, ProductVariation $variation): bool
    {
        return $this->canAccessVariation($user, $variation)
            && $user->can('product_variations.update');
    }

    public function delete(User $user, ProductVariation $variation): bool
    {
        return $this->canAccessVariation($user, $variation)
            && $user->can('product_variations.delete');
    }

    private function canAccessProduct(
        User $user,
        Product $product
    ): bool {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->restaurant_id !== null
            && (int) $user->restaurant_id === (int) $product->restaurant_id;
    }

    private function canAccessVariation(
        User $user,
        ProductVariation $variation
    ): bool {
        $variation->loadMissing('product');

        return $variation->product !== null
            && $this->canAccessProduct($user, $variation->product);
    }
}