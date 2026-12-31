<?php

namespace App\Repositories\Eloquent;

use App\Models\RecipeIngredient;
use App\Repositories\Contracts\RecipeIngredientRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentRecipeIngredientRepository implements RecipeIngredientRepositoryInterface
{
    public function getByRecipe(int $recipeId): Collection
    {
        return RecipeIngredient::query()
            ->with([
                'ingredient',
                'unit',
                'ingredient.unit',
            ])
            ->where('recipe_id', $recipeId)
            ->orderBy('id')
            ->get();
    }

    public function findById(
        int $recipeId,
        int $recipeIngredientId
    ): RecipeIngredient {
        return RecipeIngredient::query()
            ->with([
                'recipe',
                'ingredient',
                'unit',
                'ingredient.unit',
            ])
            ->where('recipe_id', $recipeId)
            ->findOrFail($recipeIngredientId);
    }

    public function create(array $data): RecipeIngredient
    {
        $recipeIngredient = RecipeIngredient::create($data);

        return $recipeIngredient->load([
            'ingredient',
            'unit',
            'ingredient.unit',
        ]);
    }

    public function update(
        int $recipeId,
        int $recipeIngredientId,
        array $data
    ): RecipeIngredient {
        $recipeIngredient = $this->findById(
            $recipeId,
            $recipeIngredientId
        );

        $recipeIngredient->update($data);

        return $recipeIngredient->fresh([
            'recipe',
            'ingredient',
            'unit',
            'ingredient.unit',
        ]);
    }

    public function delete(
        int $recipeId,
        int $recipeIngredientId
    ): bool {
        $recipeIngredient = $this->findById(
            $recipeId,
            $recipeIngredientId
        );

        return (bool) $recipeIngredient->delete();
    }

    public function ingredientExists(
        int $recipeId,
        int $ingredientId,
        ?int $ignoreId = null
    ): bool {
        return RecipeIngredient::query()
            ->where('recipe_id', $recipeId)
            ->where('ingredient_id', $ingredientId)
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    public function deleteByRecipe(int $recipeId): int
    {
        return RecipeIngredient::query()
            ->where('recipe_id', $recipeId)
            ->delete();
    }
}
