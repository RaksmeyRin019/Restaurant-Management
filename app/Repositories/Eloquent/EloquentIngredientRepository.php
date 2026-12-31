<?php

namespace App\Repositories\Eloquent;

use App\Models\Ingredient;
use App\Repositories\Contracts\IngredientRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentIngredientRepository implements IngredientRepositoryInterface
{
    /**
     * Get paginated ingredients with search filters.
     */
    public function paginate(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return Ingredient::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('benefits', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get all ingredients.
     */
    public function getAll(): Collection
    {
        return Ingredient::query()
            ->orderBy('name')
            ->get();
    }

    /**
     * Find ingredient by ID.
     */
    public function findById(int $id): Ingredient
    {
        return Ingredient::query()
            ->findOrFail($id);
    }

    /**
     * Create ingredient.
     */
    public function create(array $data): Ingredient
    {
        $ingredient = Ingredient::query()->create($data);

        return $ingredient->fresh();
    }

    /**
     * Update ingredient.
     */
    public function update(int $id, array $data): Ingredient
    {
        $ingredient = $this->findById($id);

        $ingredient->update($data);

        return $ingredient->fresh();
    }

    /**
     * Delete ingredient.
     */
    public function delete(int $id): bool
    {
        $ingredient = $this->findById($id);

        return (bool) $ingredient->delete();
    }

    /**
     * Check whether ingredient name already exists.
     */
    public function nameExists(
        string $name,
        ?int $ignoreId = null
    ): bool {
        return Ingredient::query()
            ->where('name', $name)
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }
}
