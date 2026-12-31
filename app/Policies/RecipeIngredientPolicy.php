<?php

namespace App\Policies;

use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;

class RecipeIngredientPolicy
{
    public function viewAny(User $user, Recipe $recipe): bool
    {
        return $this->canAccessRecipe($user, $recipe)
            && $user->can('recipe_ingredients.view');
    }

    public function view(User $user, RecipeIngredient $recipeIngredient): bool
    {
        $recipeIngredient->loadMissing('recipe.product');

        return $this->canAccessRecipe(
            $user,
            $recipeIngredient->recipe
        ) && $user->can('recipe_ingredients.view');
    }

    public function create(User $user, Recipe $recipe): bool
    {
        return $this->canAccessRecipe($user, $recipe)
            && $user->can('recipe_ingredients.create');
    }

    public function update(User $user, RecipeIngredient $recipeIngredient): bool
    {
        $recipeIngredient->loadMissing('recipe.product');

        return $this->canAccessRecipe(
            $user,
            $recipeIngredient->recipe
        ) && $user->can('recipe_ingredients.update');
    }

    public function delete(User $user, RecipeIngredient $recipeIngredient): bool
    {
        $recipeIngredient->loadMissing('recipe.product');

        return $this->canAccessRecipe(
            $user,
            $recipeIngredient->recipe
        ) && $user->can('recipe_ingredients.delete');
    }

    private function canAccessRecipe(User $user, Recipe $recipe): bool
    {
        $recipe->loadMissing('product');

        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->restaurant_id !== null
            && (int) $user->restaurant_id === (int) $recipe->product->restaurant_id;
    }
}