<?php

namespace App\Repositories\Eloquent;

use App\Models\Recipe;
use App\Models\Product;
use App\Repositories\Contracts\RecipeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentRecipeRepository implements RecipeRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return Recipe::query()
            ->with([
                'product',
                'branch',
                'yieldUnit',
            ])
            ->whereHas('product', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->when(
                !empty($filters['search']),
                function ($query) use ($filters) {
                    $search = $filters['search'];

                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhereHas('product', function ($productQuery) use ($search) {
                                $productQuery->where('name', 'like', "%{$search}%");
                            });
                    });
                }
            )
            ->when(
                isset($filters['product_id']),
                fn ($query) => $query->where(
                    'product_id',
                    $filters['product_id']
                )
            )
            ->when(
                array_key_exists('branch_id', $filters),
                function ($query) use ($filters) {
                    if ($filters['branch_id'] === null) {
                        $query->whereNull('branch_id');
                    } else {
                        $query->where(
                            'branch_id',
                            $filters['branch_id']
                        );
                    }
                }
            )
            ->when(
                !empty($filters['status']),
                fn ($query) => $query->where(
                    'status',
                    $filters['status']
                )
            )
            ->orderBy('product_id')
            ->orderBy('branch_id')
            ->orderByDesc('version')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getByProduct(
        int $productId,
        ?int $branchId = null
    ): Collection {
        return Recipe::query()
            ->with([
                'product',
                'branch',
                'yieldUnit',
                'ingredients.ingredient',
                'ingredients.unit',
            ])
            ->where('product_id', $productId)
            ->where(function ($query) use ($branchId) {
                if ($branchId === null) {
                    $query->whereNull('branch_id');
                } else {
                    $query->where('branch_id', $branchId)
                        ->orWhereNull('branch_id');
                }
            })
            ->orderByDesc('version')
            ->get();
    }

    public function findById(int $recipeId): Recipe
    {
        return Recipe::query()
            ->with([
                'product',
                'branch',
                'yieldUnit',
                'ingredients.ingredient',
                'ingredients.unit',
            ])
            ->findOrFail($recipeId);
    }

    public function findByProductAndBranch(
        int $productId,
        ?int $branchId = null,
        ?string $status = null
    ): ?Recipe {
        $query = Recipe::query()
            ->with([
                'product',
                'branch',
                'yieldUnit',
                'ingredients.ingredient',
                'ingredients.unit',
            ])
            ->where('product_id', $productId)
            ->where(function ($q) use ($branchId) {
                if ($branchId === null) {
                    $q->whereNull('branch_id');
                } else {
                    $q->where('branch_id', $branchId)
                        ->orWhereNull('branch_id');
                }
            });

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query
            ->orderByRaw(
                'CASE WHEN branch_id IS NULL THEN 1 ELSE 0 END'
            )
            ->orderByDesc('version')
            ->first();
    }

    public function create(array $data): Recipe
    {
        return Recipe::create($data);
    }

    public function update(
        int $recipeId,
        array $data
    ): Recipe {
        $recipe = $this->findById($recipeId);

        $recipe->update($data);

        return $recipe->fresh([
            'product',
            'branch',
            'yieldUnit',
            'ingredients.ingredient',
            'ingredients.unit',
        ]);
    }

    public function delete(int $recipeId): bool
    {
        $recipe = $this->findById($recipeId);

        return (bool) $recipe->delete();
    }

    public function getLatestVersion(
        int $productId,
        ?int $branchId = null
    ): int {
        $query = Recipe::query()
            ->where('product_id', $productId);

        if ($branchId === null) {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $branchId);
        }

        return (int) $query->max('version');
    }

    public function nameExists(
        int $productId,
        ?int $branchId,
        string $name,
        ?int $ignoreId = null
    ): bool {
        return Recipe::query()
            ->where('product_id', $productId)
            ->where('name', $name)
            ->when(
                $branchId === null,
                fn ($query) => $query->whereNull('branch_id'),
                fn ($query) => $query->where('branch_id', $branchId)
            )
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }
}
