<?php

namespace App\Repositories\Contracts;

use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UnitRepositoryInterface
{
    public function paginate(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAll(): Collection;

    public function findById(int $id): Unit;

    public function create(array $data): Unit;

    public function update(int $id, array $data): Unit;

    public function delete(int $id): bool;

    public function abbreviationExists(
        string $abbreviation,
        ?int $ignoreId = null
    ): bool;
}
