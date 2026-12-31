<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    public function findById(int $id): ?User;

    public function paginateStaff(
        int $restaurantId,
        ?array $branchIds,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    public function findStaffById(
        int $restaurantId,
        int $userId,
        ?array $branchIds = null
    ): ?User;

    public function createStaff(array $data): User;

    public function updateStaff(User $user, array $data): User;
}
