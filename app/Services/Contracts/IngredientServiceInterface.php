<?php

namespace App\Services\Contracts;

use App\Models\Ingredient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface IngredientServiceInterface
{
    /**
     * Get paginated ingredients.
     */
    public function getIngredients(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    /**
     * Get all ingredients.
     */
    public function getAllIngredients(): Collection;

    /**
     * Get ingredient details.
     */
    public function getIngredient(int $id): Ingredient;

    /**
     * Create a new ingredient.
     */
    public function createIngredient(array $data): Ingredient;

    /**
     * Update an ingredient.
     */
    public function updateIngredient(
        int $id,
        array $data
    ): Ingredient;

    /**
     * Delete an ingredient.
     */
    public function deleteIngredient(int $id): bool;
}
