<?php

namespace App\Services\Contracts;

use App\Models\RecipeIngredient;
use Illuminate\Database\Eloquent\Collection;

interface RecipeIngredientServiceInterface
{
    public function getIngredients(
        int $restaurantId,
        int $recipeId
    ): Collection;

    public function getIngredient(
        int $restaurantId,
        int $recipeId,
        int $recipeIngredientId
    ): RecipeIngredient;

    public function addIngredient(
        int $restaurantId,
        int $recipeId,
        array $data
    ): RecipeIngredient;

    public function updateIngredient(
        int $restaurantId,
        int $recipeId,
        int $recipeIngredientId,
        array $data
    ): RecipeIngredient;

    public function removeIngredient(
        int $restaurantId,
        int $recipeId,
        int $recipeIngredientId
    ): bool;

    public function calculateIngredientQuantity(
        float $quantity,
        float $wastagePercentage
    ): float;
}
