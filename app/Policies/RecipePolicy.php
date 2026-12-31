<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;

class RecipePolicy
{
    public function viewAny(User $user, ?Product $product = null): bool
    {
        if ($product && !$this->canAccessProduct($user, $product)) {
            return false;
        }

        return $user->can('recipes.view');
    }

    public function view(User $user, Recipe $recipe): bool
    {
        return $this->canAccessProduct($user, $recipe->product)
            && $user->can('recipes.view');
    }

    public function create(User $user, ?Product $product = null): bool
    {
        if ($product && !$this->canAccessProduct($user, $product)) {
            return false;
        }

        return $user->can('recipes.create');
    }

    public function update(User $user, Recipe $recipe): bool
    {
        return $this->canAccessProduct($user, $recipe->product)
            && $user->can('recipes.update');
    }

    public function delete(User $user, Recipe $recipe): bool
    {
        return $this->canAccessProduct($user, $recipe->product)
            && $user->can('recipes.delete');
    }

    private function canAccessProduct(User $user, Product $product): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->restaurant_id !== null
            && (int) $user->restaurant_id === (int) $product->restaurant_id;
    }
}
