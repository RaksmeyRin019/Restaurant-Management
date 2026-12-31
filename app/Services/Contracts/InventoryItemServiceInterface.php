<?php

namespace App\Services\Contracts;

use App\Models\InventoryItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryItemServiceInterface
{
    public function getInventoryItems(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getActiveInventoryItems(
        int $restaurantId
    ): Collection;

    public function getInventoryItem(
        int $restaurantId,
        int $inventoryItemId
    ): InventoryItem;

    public function createInventoryItem(
        int $restaurantId,
        array $data
    ): InventoryItem;

    public function updateInventoryItem(
        int $restaurantId,
        int $inventoryItemId,
        array $data
    ): InventoryItem;

    public function deleteInventoryItem(
        int $restaurantId,
        int $inventoryItemId
    ): bool;
}
