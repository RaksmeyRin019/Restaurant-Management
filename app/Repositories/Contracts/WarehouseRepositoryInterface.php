<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface WarehouseRepositoryInterface
{
    public function paginate(User $user,array $filters = [],int $perPage = 10): LengthAwarePaginator;

    public function getAccessibleWarehouses(User $user,?int $branchId = null): Collection;

    public function findById(User $user,int $id): Warehouse;

    public function create(array $data): Warehouse;

    public function update(int $id,array $data): Warehouse;

    public function delete(int $id): bool;

    public function warehouseCodeExists(int $branchId,string $warehouseCode,?int $ignoreId = null): bool;

    public function hasOtherDefaultWarehouse(int $branchId,?int $ignoreId = null): bool;
}
