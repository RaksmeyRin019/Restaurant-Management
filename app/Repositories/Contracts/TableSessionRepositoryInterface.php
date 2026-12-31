<?php

namespace App\Repositories\Contracts;

use App\Models\TableSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface TableSessionRepositoryInterface
{
    public function paginate(
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    public function findById(int $id): ?TableSession;

    public function findByIdForUpdate(int $id): ?TableSession;

    public function getActiveByTable(int $restaurantTableId): ?TableSession;

    public function getByTable(
        int $restaurantTableId
    ): Collection;

    public function create(array $data): TableSession;

    public function update(
        TableSession $session,
        array $data
    ): bool;

    public function delete(TableSession $session): bool;
}
