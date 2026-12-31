<?php

namespace App\Services\Contracts;

use App\Models\Recipe;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface RecipeServiceInterface
{
    public function getRecipes(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getRecipesByProduct(
        int $restaurantId,
        int $productId,
        ?int $branchId = null
    ): Collection;

    public function getRecipe(
        int $restaurantId,
        int $recipeId
    ): Recipe;

    public function getActiveRecipe(
        int $restaurantId,
        int $productId,
        ?int $branchId = null
    ): ?Recipe;

    public function createRecipe(
        int $restaurantId,
        array $data
    ): Recipe;

    public function updateRecipe(
        int $restaurantId,
        int $recipeId,
        array $data
    ): Recipe;

    public function createNewVersion(
        int $restaurantId,
        int $recipeId,
        array $data = []
    ): Recipe;

    public function deleteRecipe(
        int $restaurantId,
        int $recipeId
    ): bool;

    public function activateRecipe(
        int $restaurantId,
        int $recipeId
    ): Recipe;

    public function deactivateRecipe(
        int $restaurantId,
        int $recipeId
    ): Recipe;
}
