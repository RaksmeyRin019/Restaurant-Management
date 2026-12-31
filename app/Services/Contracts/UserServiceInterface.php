<?php

namespace App\Services\Contracts;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserServiceInterface
{
    public function getUsers(int $perPage = 15): LengthAwarePaginator;

    public function getUser(int $id): ?User;

    public function getStaffMembers(
        int $restaurantId,
        ?array $branchIds,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    public function getStaffMember(
        int $restaurantId,
        int $userId,
        ?array $branchIds = null
    ): ?User;

    public function createStaff(
        int $restaurantId,
        array $data
    ): User;

    public function updateStaff(
        User $staff,
        array $data
    ): User;

}