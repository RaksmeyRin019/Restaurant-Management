<?php

namespace App\Services\Contracts;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CategoryServiceInterface
{
    public function getCategories(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getCategory(
        int $restaurantId,
        int $categoryId
    ): Category;

    public function getParentCategories(
        int $restaurantId,
        ?int $exceptId = null
    );

    public function createCategory(
        int $restaurantId,
        array $data
    ): Category;

    public function updateCategory(
        int $restaurantId,
        int $categoryId,
        array $data
    ): Category;

    public function deleteCategory(
        int $restaurantId,
        int $categoryId
    ): bool;
}