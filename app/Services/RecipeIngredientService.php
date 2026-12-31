<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Unit;
use App\Repositories\Contracts\RecipeIngredientRepositoryInterface;
use App\Services\Contracts\RecipeIngredientServiceInterface;
use App\Services\Contracts\UnitConversionServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecipeIngredientService implements RecipeIngredientServiceInterface
{
    public function __construct(
        protected RecipeIngredientRepositoryInterface $ingredientRepository,
        protected UnitConversionServiceInterface $unitConversionService
    ) {}

    public function getIngredients(
        int $restaurantId,
        int $recipeId
    ): Collection {
        $this->getAccessibleRecipe($restaurantId, $recipeId);

        return $this->ingredientRepository->getByRecipe($recipeId);
    }

    public function getIngredient(
        int $restaurantId,
        int $recipeId,
        int $recipeIngredientId
    ): RecipeIngredient {
        $this->getAccessibleRecipe($restaurantId, $recipeId);

        return $this->ingredientRepository->findById(
            $recipeId,
            $recipeIngredientId
        );
    }

    public function addIngredient(
        int $restaurantId,
        int $recipeId,
        array $data
    ): RecipeIngredient {
        $recipe = $this->getAccessibleRecipe(
            $restaurantId,
            $recipeId
        );

        $this->ensureRecipeEditable($recipe);

        $this->validateIngredientData(
            $restaurantId,
            $recipeId,
            $data
        );

        return DB::transaction(function () use ($recipeId, $data) {
            return $this->ingredientRepository->create([
                'recipe_id' => $recipeId,
                'ingredient_id' => $data['ingredient_id'],
                'quantity' => $data['quantity'],
                'unit_id' => $data['unit_id'],
                'wastage_percentage' => $data['wastage_percentage'] ?? 0,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function updateIngredient(
        int $restaurantId,
        int $recipeId,
        int $recipeIngredientId,
        array $data
    ): RecipeIngredient {
        $recipe = $this->getAccessibleRecipe(
            $restaurantId,
            $recipeId
        );

        $this->ensureRecipeEditable($recipe);

        $recipeIngredient = $this->ingredientRepository->findById(
            $recipeId,
            $recipeIngredientId
        );

        $mergedData = array_merge(
            $recipeIngredient->only([
                'ingredient_id',
                'quantity',
                'unit_id',
                'wastage_percentage',
                'notes',
            ]),
            $data
        );

        $this->validateIngredientData(
            $restaurantId,
            $recipeId,
            $mergedData,
            $recipeIngredientId
        );

        return DB::transaction(function () use (
            $recipeId,
            $recipeIngredientId,
            $data
        ) {
            return $this->ingredientRepository->update(
                $recipeId,
                $recipeIngredientId,
                $data
            );
        });
    }

    public function removeIngredient(
        int $restaurantId,
        int $recipeId,
        int $recipeIngredientId
    ): bool {
        $recipe = $this->getAccessibleRecipe(
            $restaurantId,
            $recipeId
        );

        $this->ensureRecipeEditable($recipe);

        return $this->ingredientRepository->delete(
            $recipeId,
            $recipeIngredientId
        );
    }

    public function calculateIngredientQuantity(
        float $quantity,
        float $wastagePercentage
    ): float {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be greater than zero.',
            ]);
        }

        if ($wastagePercentage < 0 || $wastagePercentage > 100) {
            throw ValidationException::withMessages([
                'wastage_percentage' => 'Wastage percentage must be between 0 and 100.',
            ]);
        }

        return round(
            $quantity * (1 + ($wastagePercentage / 100)),
            4
        );
    }

    private function validateIngredientData(
        int $restaurantId,
        int $recipeId,
        array $data,
        ?int $ignoreId = null
    ): void {
        $ingredient = Ingredient::query()
            ->where('id', $data['ingredient_id'])
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->first();

        if (!$ingredient) {
            throw ValidationException::withMessages([
                'ingredient_id' => 'The selected ingredient is invalid or inactive.',
            ]);
        }

        if ($this->ingredientRepository->ingredientExists(
            $recipeId,
            (int) $data['ingredient_id'],
            $ignoreId
        )) {
            throw ValidationException::withMessages([
                'ingredient_id' => 'This ingredient already exists in the selected recipe.',
            ]);
        }

        if ((float) $data['quantity'] <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be greater than zero.',
            ]);
        }

        $wastage = (float) ($data['wastage_percentage'] ?? 0);

        if ($wastage < 0 || $wastage > 100) {
            throw ValidationException::withMessages([
                'wastage_percentage' => 'Wastage percentage must be between 0 and 100.',
            ]);
        }

        $recipeUnit = Unit::query()
            ->where('id', $data['unit_id'])
            ->where('is_active', true)
            ->first();

        if (!$recipeUnit) {
            throw ValidationException::withMessages([
                'unit_id' => 'Please select an active unit.',
            ]);
        }

        $ingredientUnit = $ingredient->unit;

        if (!$ingredientUnit || !$ingredientUnit->is_active) {
            throw ValidationException::withMessages([
                'ingredient_id' => 'The ingredient base unit is inactive or unavailable.',
            ]);
        }

        if ($recipeUnit->unit_type !== $ingredientUnit->unit_type) {
            throw ValidationException::withMessages([
                'unit_id' => 'The recipe unit must have the same unit type as the ingredient base unit.',
            ]);
        }

        if (!$this->unitConversionService->hasConversion(
            (int) $recipeUnit->id,
            (int) $ingredientUnit->id
        )) {
            throw ValidationException::withMessages([
                'unit_id' => 'No conversion is configured from the recipe unit to the ingredient base unit.',
            ]);
        }
    }

    private function getAccessibleRecipe(
        int $restaurantId,
        int $recipeId
    ): Recipe {
        $recipe = Recipe::query()
            ->with('product')
            ->whereHas('product', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->find($recipeId);

        if (!$recipe) {
            throw ValidationException::withMessages([
                'recipe' => 'Recipe not found or does not belong to this restaurant.',
            ]);
        }

        return $recipe;
    }

    private function ensureRecipeEditable(Recipe $recipe): void
    {
        if ($recipe->status === 'active') {
            throw ValidationException::withMessages([
                'recipe' => 'Active recipes cannot be modified. Create a new version instead.',
            ]);
        }
    }
}
