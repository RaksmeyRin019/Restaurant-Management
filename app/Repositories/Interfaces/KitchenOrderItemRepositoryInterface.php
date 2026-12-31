<?php

namespace App\Repositories\Interfaces;

use App\Models\KitchenOrderItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface KitchenOrderItemRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 20
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $kitchenItemId,
        ?array $branchIds = null
    ): ?KitchenOrderItem;

    public function findByIdForUpdate(
        int $restaurantId,
        int $kitchenItemId,
        ?array $branchIds = null
    ): ?KitchenOrderItem;

    public function update(
        KitchenOrderItem $kitchenItem,
        array $data
    ): KitchenOrderItem;
}