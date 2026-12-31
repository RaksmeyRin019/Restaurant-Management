<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Repositories\Contracts\IngredientRepositoryInterface;
use App\Services\Contracts\IngredientServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IngredientService implements IngredientServiceInterface
{
    public function __construct(
        protected IngredientRepositoryInterface $ingredientRepository
    ) {}

    /**
     * Get paginated ingredients.
     */
    public function getIngredients(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->ingredientRepository->paginate(
            $filters,
            $perPage
        );
    }

    /**
     * Get all ingredients.
     */
    public function getAllIngredients(): Collection
    {
        return $this->ingredientRepository->getAll();
    }

    /**
     * Get ingredient details.
     */
    public function getIngredient(int $id): Ingredient
    {
        return $this->ingredientRepository->findById($id);
    }

    /**
     * Create a new ingredient.
     */
    public function createIngredient(array $data): Ingredient
    {
        $this->validateIngredientName($data['name']);

        return DB::transaction(function () use ($data) {
            return $this->ingredientRepository->create($data);
        });
    }

    /**
     * Update an ingredient.
     */
    public function updateIngredient(
        int $id,
        array $data
    ): Ingredient {
        $ingredient = $this->ingredientRepository->findById($id);

        $this->validateIngredientName(
            $data['name'],
            $ingredient->id
        );

        return DB::transaction(function () use ($id, $data) {
            return $this->ingredientRepository->update(
                $id,
                $data
            );
        });
    }

    /**
     * Delete an ingredient.
     */
    public function deleteIngredient(int $id): bool
    {
        $ingredient = $this->ingredientRepository->findById($id);

        $this->ensureIngredientCanBeDeleted($ingredient);

        return DB::transaction(function () use ($id) {
            return $this->ingredientRepository->delete($id);
        });
    }

    /**
     * Validate unique ingredient name.
     */
    private function validateIngredientName(
        string $name,
        ?int $ignoreId = null
    ): void {
        if (
            $this->ingredientRepository->nameExists(
                $name,
                $ignoreId
            )
        ) {
            throw ValidationException::withMessages([
                'name' => 'This ingredient name already exists.',
            ]);
        }
    }

    /**
     * Prevent deleting ingredients used by products.
     */
    private function ensureIngredientCanBeDeleted(
        Ingredient $ingredient
    ): void {
        if ($ingredient->products()->exists()) {
            throw ValidationException::withMessages([
                'ingredient' => 'This ingredient cannot be deleted because it is already associated with products.',
            ]);
        }
    }
}
