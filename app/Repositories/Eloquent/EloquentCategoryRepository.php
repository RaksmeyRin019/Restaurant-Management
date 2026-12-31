<?php

namespace App\Repositories\Eloquent;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return Category::query()
            ->with(['parent'])
            ->withCount(['products', 'children'])
            ->where('restaurant_id', $restaurantId)
            ->when($filters['search'] ?? null, function (
                Builder $query,
                string $search
            ) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(
                array_key_exists('is_active', $filters)
                    && $filters['is_active'] !== '',
                fn (Builder $query) => $query->where(
                    'is_active',
                    $filters['is_active']
                )
            )
            ->when(
                array_key_exists('parent_id', $filters)
                    && $filters['parent_id'] !== '',
                function (Builder $query) use ($filters) {
                    if ($filters['parent_id'] === 'root') {
                        $query->whereNull('parent_id');
                    } else {
                        $query->where(
                            'parent_id',
                            $filters['parent_id']
                        );
                    }
                }
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $categoryId
    ): Category {
        return Category::query()
            ->where('restaurant_id', $restaurantId)
            ->with(['parent', 'children'])
            ->withCount(['products', 'children'])
            ->findOrFail($categoryId);
    }

    public function getParentCategories(
        int $restaurantId,
        ?int $exceptId = null
    ) {
        return Category::query()
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->when(
                $exceptId !== null,
                fn (Builder $query) => $query->where('id', '!=', $exceptId)
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function update(
        Category $category,
        array $data
    ): Category {
        $category->update($data);

        return $category->refresh();
    }

    public function delete(Category $category): bool
    {
        return (bool) $category->delete();
    }

    public function categoryNameExists(
        int $restaurantId,
        string $name,
        ?int $parentId = null,
        ?int $exceptId = null
    ): bool {
        return Category::withTrashed()
            ->where('restaurant_id', $restaurantId)
            ->where('name', $name)
            ->when(
                $parentId === null,
                fn (Builder $query) => $query->whereNull('parent_id'),
                fn (Builder $query) => $query->where('parent_id', $parentId)
            )
            ->when(
                $exceptId !== null,
                fn (Builder $query) => $query->where('id', '!=', $exceptId)
            )
            ->exists();
    }

    public function hasProducts(Category $category): bool
    {
        return $category->products()
            ->withTrashed()
            ->exists();
    }

    public function hasChildren(Category $category): bool
    {
        return $category->children()
            ->withTrashed()
            ->exists();
    }
}
