<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Unit;
use App\Repositories\Contracts\RecipeRepositoryInterface;
use App\Services\Contracts\RecipeServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecipeService implements RecipeServiceInterface
{
    public function __construct(
        protected RecipeRepositoryInterface $recipeRepository
    ) {}

    public function getRecipes(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->recipeRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getRecipesByProduct(
        int $restaurantId,
        int $productId,
        ?int $branchId = null
    ): Collection {
        $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            $productId
        );

        if ($branchId !== null) {
            $this->ensureBranchBelongsToRestaurant(
                $restaurantId,
                $branchId
            );
        }

        return $this->recipeRepository->getByProduct(
            $productId,
            $branchId
        );
    }

    public function getRecipe(
        int $restaurantId,
        int $recipeId
    ): Recipe {
        $recipe = $this->recipeRepository->findById($recipeId);

        $this->ensureRecipeBelongsToRestaurant(
            $restaurantId,
            $recipe
        );

        return $recipe;
    }

    public function getActiveRecipe(
        int $restaurantId,
        int $productId,
        ?int $branchId = null
    ): ?Recipe {
        $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            $productId
        );

        if ($branchId !== null) {
            $this->ensureBranchBelongsToRestaurant(
                $restaurantId,
                $branchId
            );
        }

        return $this->recipeRepository->findByProductAndBranch(
            $productId,
            $branchId,
            'active'
        );
    }

    public function createRecipe(
        int $restaurantId,
        array $data
    ): Recipe {
        $this->validateRecipeData($restaurantId, $data);

        return DB::transaction(function () use ($data) {
            $version = $this->recipeRepository->getLatestVersion(
                $data['product_id'],
                $data['branch_id'] ?? null
            ) + 1;

            $data['version'] = $version;
            $data['status'] = $data['status'] ?? 'draft';

            return $this->recipeRepository->create($data);
        });
    }

    
    public function updateRecipe(
        int $restaurantId,
        int $recipeId,
        array $data
    ): Recipe {
        $recipe = $this->getRecipe($restaurantId, $recipeId);

        if ($recipe->status === 'active') {
            throw ValidationException::withMessages([
                'recipe' => 'Active recipes cannot be edited. Create a new version instead.',
            ]);
        }

        $mergedData = array_merge(
            $recipe->only([
                'id',
                'product_id',
                'branch_id',
                'name',
                'yield_quantity',
                'yield_unit_id',
            ]),
            $data
        );

        $this->validateRecipeData($restaurantId, $mergedData);

        return DB::transaction(function () use ($recipeId, $data) {
            return $this->recipeRepository->update(
                $recipeId,
                $data
            );
        });
    }


    
    public function createNewVersion(
        int $restaurantId,
        int $recipeId,
        array $data = []
    ): Recipe {
        $oldRecipe = $this->getRecipe($restaurantId, $recipeId);

        return DB::transaction(function () use (
            $restaurantId,
            $oldRecipe,
            $data
        ) {
            // Keep the same product and branch as the original recipe.
            $newData = array_merge(
                $oldRecipe->only([
                    'product_id',
                    'branch_id',
                    'name',
                    'yield_quantity',
                    'yield_unit_id',
                    'notes',
                ]),
                $data
            );

            // Prevent changing the recipe ownership context.
            $newData['product_id'] = $oldRecipe->product_id;
            $newData['branch_id'] = $oldRecipe->branch_id;

            $this->validateRecipeData(
                $restaurantId,
                $newData
            );

            $newData['version'] = $this->recipeRepository
                ->getLatestVersion(
                    $oldRecipe->product_id,
                    $oldRecipe->branch_id
                ) + 1;

            $newData['status'] = 'draft';

            $newRecipe = $this->recipeRepository->create($newData);

            foreach ($oldRecipe->ingredients as $ingredient) {
                $newRecipe->ingredients()->create([
                    'ingredient_id' => $ingredient->ingredient_id,
                    'quantity' => $ingredient->quantity,
                    'unit_id' => $ingredient->unit_id,
                    'wastage_percentage' => $ingredient->wastage_percentage,
                    'notes' => $ingredient->notes,
                ]);
            }

            return $newRecipe->load([
                'product',
                'branch',
                'yieldUnit',
                'ingredients.ingredient',
                'ingredients.unit',
            ]);
        });
    }

    public function deleteRecipe(
        int $restaurantId,
        int $recipeId
    ): bool {
        $recipe = $this->getRecipe($restaurantId, $recipeId);

        if ($recipe->status === 'active') {
            throw ValidationException::withMessages([
                'recipe' => 'Active recipes cannot be deleted.',
            ]);
        }

        if ($recipe->ingredients()->exists()) {
            throw ValidationException::withMessages([
                'recipe' => 'This recipe cannot be deleted because it contains ingredients.',
            ]);
        }

        return $this->recipeRepository->delete($recipeId);
    }

    public function activateRecipe(
        int $restaurantId,
        int $recipeId
    ): Recipe {
        $recipe = $this->getRecipe($restaurantId, $recipeId);

        if (!$recipe->ingredients()->exists()) {
            throw ValidationException::withMessages([
                'recipe' => 'A recipe must contain at least one ingredient before activation.',
            ]);
        }

        if (!$recipe->yieldUnit()->where('is_active', true)->exists()) {
            throw ValidationException::withMessages([
                'yield_unit_id' => 'The recipe yield unit must be active.',
            ]);
        }

        return DB::transaction(function () use ($recipe) {
            Recipe::query()
                ->where('product_id', $recipe->product_id)
                ->where('branch_id', $recipe->branch_id)
                ->where('id', '!=', $recipe->id)
                ->where('status', 'active')
                ->update(['status' => 'inactive']);

            return $this->recipeRepository->update(
                $recipe->id,
                ['status' => 'active']
            );
        });
    }

    public function deactivateRecipe(
        int $restaurantId,
        int $recipeId
    ): Recipe {
        $recipe = $this->getRecipe($restaurantId, $recipeId);

        if ($recipe->status !== 'active') {
            throw ValidationException::withMessages([
                'recipe' => 'Only active recipes can be deactivated.',
            ]);
        }

        return $this->recipeRepository->update(
            $recipeId,
            ['status' => 'inactive']
        );
    }

    private function validateRecipeData(
        int $restaurantId,
        array $data
    ): void {
        $product = $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            (int) $data['product_id']
        );

        if (!empty($data['branch_id'])) {
            $this->ensureBranchBelongsToRestaurant(
                $restaurantId,
                (int) $data['branch_id']
            );
        }

        $yieldUnit = Unit::query()
            ->where('id', $data['yield_unit_id'])
            ->where('is_active', true)
            ->first();

        if (!$yieldUnit) {
            throw ValidationException::withMessages([
                'yield_unit_id' => 'Please select an active yield unit.',
            ]);
        }

        if ((float) $data['yield_quantity'] <= 0) {
            throw ValidationException::withMessages([
                'yield_quantity' => 'Yield quantity must be greater than zero.',
            ]);
        }

        if (isset($data['name'])) {
            if ($this->recipeRepository->nameExists(
                (int) $product->id,
                $data['branch_id'] ?? null,
                $data['name'],
                $data['id'] ?? null
            )) {
                throw ValidationException::withMessages([
                    'name' => 'This recipe name already exists for this product and branch.',
                ]);
            }
        }
    }

    private function ensureProductBelongsToRestaurant(
        int $restaurantId,
        int $productId
    ): Product {
        $product = Product::query()
            ->where('id', $productId)
            ->where('restaurant_id', $restaurantId)
            ->first();

        if (!$product) {
            throw ValidationException::withMessages([
                'product_id' => 'The selected product does not belong to this restaurant.',
            ]);
        }

        return $product;
    }

    private function ensureBranchBelongsToRestaurant(
        int $restaurantId,
        int $branchId
    ): Branch {
        $branch = Branch::query()
            ->where('id', $branchId)
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->first();

        if (!$branch) {
            throw ValidationException::withMessages([
                'branch_id' => 'The selected branch is invalid or inactive.',
            ]);
        }

        return $branch;
    }

    private function ensureRecipeBelongsToRestaurant(
        int $restaurantId,
        Recipe $recipe
    ): void {
        $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            $recipe->product_id
        );
    }
}
