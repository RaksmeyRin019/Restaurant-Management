<?php

namespace App\Services\Contracts;

use App\Models\InventoryStock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryStockServiceInterface
{
    public function getInventoryStocks(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getStocksByWarehouse(
        int $restaurantId,
        int $warehouseId
    ): Collection;

    public function getInventoryStock(
        int $restaurantId,
        int $stockId
    ): InventoryStock;

    public function getStockByWarehouseAndItem(
        int $warehouseId,
        int $inventoryItemId
    ): ?InventoryStock;

    public function receiveStock(
        int $restaurantId,
        int $warehouseId,
        int $inventoryItemId,
        float $quantity,
        float $unitCost
    ): InventoryStock;

    public function getTotalStockQuantity(
        int $restaurantId,
        int $inventoryItemId
    ): float;
}