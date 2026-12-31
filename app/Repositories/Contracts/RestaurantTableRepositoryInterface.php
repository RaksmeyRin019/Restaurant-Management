<?php

namespace App\Repositories\Contracts;

use App\Models\RestaurantTable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface RestaurantTableRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        ?array $branchIds = null,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $tableId,
        ?array $branchIds = null
    ): ?RestaurantTable;

    public function findByIdForUpdate(
        int $restaurantId,
        int $tableId
    ): ?RestaurantTable;

    public function create(array $data): RestaurantTable;

    public function update(
        RestaurantTable $table,
        array $data
    ): RestaurantTable;

    public function delete(RestaurantTable $table): bool;

    public function tableNumberExists(
        int $branchId,
        string $tableNumber,
        ?int $ignoreId = null
    ): bool;

    public function branchBelongsToRestaurant(
        int $restaurantId,
        int $branchId
    ): bool;
}
