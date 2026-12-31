<?php

namespace App\Repositories\Contracts;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CategoryRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $categoryId
    ): Category;

    public function getParentCategories(
        int $restaurantId,
        ?int $exceptId = null
    );

    public function create(array $data): Category;

    public function update(
        Category $category,
        array $data
    ): Category;

    public function delete(Category $category): bool;

    public function categoryNameExists(
        int $restaurantId,
        string $name,
        ?int $parentId = null,
        ?int $exceptId = null
    ): bool;

    public function hasProducts(Category $category): bool;

    public function hasChildren(Category $category): bool;
}