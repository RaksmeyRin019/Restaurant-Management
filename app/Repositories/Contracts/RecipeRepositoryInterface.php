<?php

namespace App\Repositories\Contracts;

use App\Models\Recipe;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface RecipeRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getByProduct(
        int $productId,
        ?int $branchId = null
    ): Collection;

    public function findById(
        int $recipeId
    ): Recipe;

    public function findByProductAndBranch(
        int $productId,
        ?int $branchId = null,
        ?string $status = null
    ): ?Recipe;

    public function create(array $data): Recipe;

    public function update(
        int $recipeId,
        array $data
    ): Recipe;

    public function delete(int $recipeId): bool;

    public function getLatestVersion(
        int $productId,
        ?int $branchId = null
    ): int;

    public function nameExists(
        int $productId,
        ?int $branchId,
        string $name,
        ?int $ignoreId = null
    ): bool;
}
