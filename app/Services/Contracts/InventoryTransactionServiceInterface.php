<?php

namespace App\Services\Contracts;

use App\Models\InventoryTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryTransactionServiceInterface
{
    public function getTransactions(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getTransactionsByWarehouse(
        int $restaurantId,
        int $warehouseId
    ): Collection;

    public function getTransactionsByInventoryItem(
        int $restaurantId,
        int $inventoryItemId
    ): Collection;

    public function getTransaction(
        int $restaurantId,
        int $transactionId
    ): InventoryTransaction;

    public function recordStockIn(
        int $restaurantId,
        int $warehouseId,
        int $inventoryItemId,
        float $quantity,
        float $unitCost,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null
    ): InventoryTransaction;

    public function recordStockOut(
        int $restaurantId,
        int $warehouseId,
        int $inventoryItemId,
        float $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null
    ): InventoryTransaction;
}
