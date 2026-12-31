<?php

namespace App\Repositories\Contracts;

use App\Models\Ingredient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface IngredientRepositoryInterface
{
    public function paginate(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAll(): Collection;

    public function findById(int $id): Ingredient;

    public function create(array $data): Ingredient;

    public function update(int $id, array $data): Ingredient;

    public function delete(int $id): bool;

    public function nameExists(
        string $name,
        ?int $ignoreId = null
    ): bool;
}
