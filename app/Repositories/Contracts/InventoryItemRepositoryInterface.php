<?php

namespace App\Repositories\Contracts;

use App\Models\InventoryItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryItemRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getActiveByRestaurant(
        int $restaurantId
    ): Collection;

    public function findById(
        int $restaurantId,
        int $inventoryItemId
    ): InventoryItem;

    public function create(array $data): InventoryItem;

    public function update(
        int $restaurantId,
        int $inventoryItemId,
        array $data
    ): InventoryItem;

    public function delete(
        int $restaurantId,
        int $inventoryItemId
    ): bool;

    public function sourceExists(
        int $restaurantId,
        ?int $ingredientId = null,
        ?int $productVariationId = null,
        ?int $ignoreId = null
    ): bool;

    public function hasStocks(int $inventoryItemId): bool;

    public function hasTransactions(int $inventoryItemId): bool;

    public function hasAdjustmentHistory(int $inventoryItemId): bool;

    public function hasTransferHistory(int $inventoryItemId): bool;

    public function findByIdForUpdate(
        int $restaurantId,
        int $inventoryItemId
    ): InventoryItem;
}
