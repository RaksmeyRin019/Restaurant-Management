<?php

namespace App\Policies;

use App\Models\Ingredient;
use App\Models\User;

class IngredientPolicy
{
    /**
     * View ingredient list.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('ingredients.view');
    }

    /**
     * View ingredient details.
     */
    public function view(User $user, Ingredient $ingredient): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('ingredients.view');
    }

    /**
     * Create ingredient.
     */
    public function create(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('ingredients.create');
    }

    /**
     * Update ingredient.
     */
    public function update(User $user, Ingredient $ingredient): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('ingredients.update');
    }

    /**
     * Delete ingredient.
     */
    public function delete(User $user, Ingredient $ingredient): bool
    {
        return $user->hasRole('super_admin')
            || $user->can('ingredients.delete');
    }
}
