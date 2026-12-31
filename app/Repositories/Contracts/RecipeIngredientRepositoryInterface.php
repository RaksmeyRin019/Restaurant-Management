<?php

namespace App\Repositories\Contracts;

use App\Models\RecipeIngredient;
use Illuminate\Database\Eloquent\Collection;

interface RecipeIngredientRepositoryInterface
{
    public function getByRecipe(
        int $recipeId
    ): Collection;

    public function findById(
        int $recipeId,
        int $recipeIngredientId
    ): RecipeIngredient;

    public function create(array $data): RecipeIngredient;

    public function update(
        int $recipeId,
        int $recipeIngredientId,
        array $data
    ): RecipeIngredient;

    public function delete(
        int $recipeId,
        int $recipeIngredientId
    ): bool;

    public function ingredientExists(
        int $recipeId,
        int $ingredientId,
        ?int $ignoreId = null
    ): bool;

    public function deleteByRecipe(
        int $recipeId
    ): int;
}
