<?php

namespace App\Repositories\Contracts;

use App\Models\InventoryTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryTransactionRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getByWarehouse(
        int $restaurantId,
        int $warehouseId
    ): Collection;

    public function getByInventoryItem(
        int $restaurantId,
        int $inventoryItemId
    ): Collection;

    public function findById(
        int $restaurantId,
        int $transactionId
    ): InventoryTransaction;

    public function create(array $data): InventoryTransaction;
}
