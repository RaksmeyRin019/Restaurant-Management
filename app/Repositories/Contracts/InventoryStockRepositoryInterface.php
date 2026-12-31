<?php

namespace App\Repositories\Contracts;

use App\Models\InventoryStock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryStockRepositoryInterface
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

    public function findById(
        int $restaurantId,
        int $stockId
    ): InventoryStock;

    public function findByWarehouseAndItem(
        int $warehouseId,
        int $inventoryItemId
    ): ?InventoryStock;

    public function findByWarehouseAndItemForUpdate(
        int $warehouseId,
        int $inventoryItemId
    ): ?InventoryStock;

    public function create(array $data): InventoryStock;

    public function update(
        InventoryStock $inventoryStock,
        array $data
    ): InventoryStock;
}
