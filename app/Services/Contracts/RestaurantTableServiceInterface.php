<?php

namespace App\Services\Contracts;

use App\Models\RestaurantTable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface RestaurantTableServiceInterface
{
    public function getTables(
        int $restaurantId,
        ?array $branchIds = null,
        array $filters = []
    ): LengthAwarePaginator;

    public function getTable(
        int $restaurantId,
        int $tableId,
        ?array $branchIds = null
    ): RestaurantTable;

    public function createTable(
        int $restaurantId,
        array $data
    ): RestaurantTable;

    public function updateTable(
        int $restaurantId,
        int $tableId,
        array $data
    ): RestaurantTable;

    public function regenerateQrToken(
        int $restaurantId,
        int $tableId
    ): RestaurantTable;

    public function deleteTable(
        int $restaurantId,
        int $tableId
    ): void;
}