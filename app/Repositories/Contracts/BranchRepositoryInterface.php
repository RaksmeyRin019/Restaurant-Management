<?php

namespace App\Repositories\Contracts;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Ramsey\Collection\Collection;

interface BranchRepositoryInterface
{
    public function paginate(User $user,array $filters = [],int $perPage = 10): LengthAwarePaginator;

    public function getAccessibleBranches(User $user): Collection;

    public function findById(User $user, int $id): Branch;

    public function create(array $data): Branch;

    public function update(int $id, array $data): Branch;

    public function delete(int $id): bool;

    public function branchCodeExists(int $restaurantId,string $branchCode,?int $ignoreId = null): bool;
}
