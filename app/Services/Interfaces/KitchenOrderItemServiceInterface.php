<?php

namespace App\Services\Interfaces;

use App\Models\KitchenOrderItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface KitchenOrderItemServiceInterface
{
    public function getKitchenItems(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 20
    ): LengthAwarePaginator;

    public function getKitchenItem(
        int $restaurantId,
        int $kitchenItemId,
        ?array $branchIds = null
    ): KitchenOrderItem;

    public function updateStatus(
        int $restaurantId,
        int $kitchenItemId,
        string $status,
        ?array $branchIds = null
    ): KitchenOrderItem;

    public function assignStaff(
        int $restaurantId,
        int $kitchenItemId,
        ?int $userId,
        ?array $branchIds = null
    ): KitchenOrderItem;

    public function updatePriority(
        int $restaurantId,
        int $kitchenItemId,
        int $priority,
        ?array $branchIds = null
    ): KitchenOrderItem;

    public function updateNotes(
        int $restaurantId,
        int $kitchenItemId,
        ?string $notes,
        ?array $branchIds = null
    ): KitchenOrderItem;
}
