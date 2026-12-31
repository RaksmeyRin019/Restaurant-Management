<?php

namespace App\Services\Contracts;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface WarehouseServiceInterface
{
    public function getWarehouses(
        User $user,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAccessibleWarehouses(
        User $user,
        ?int $branchId = null
    ): Collection;

    public function getWarehouse(
        User $user,
        int $id
    ): Warehouse;

    public function createWarehouse(
        User $user,
        array $data
    ): Warehouse;

    public function updateWarehouse(
        User $user,
        int $id,
        array $data
    ): Warehouse;

    public function deleteWarehouse(
        User $user,
        int $id
    ): bool;
}
