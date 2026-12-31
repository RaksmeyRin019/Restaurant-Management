<?php

namespace App\Services\Interfaces;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderServiceInterface
{
    public function getOrders(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function getOrder(
        int $restaurantId,
        int $orderId
    ): Order;

    public function createDraft(
        int $restaurantId,
        array $data,
        array $items
    ): Order;

    public function updateDraft(
        int $restaurantId,
        int $orderId,
        array $data,
        array $items
    ): Order;

    public function deleteDraft(
        int $restaurantId,
        int $orderId
    ): bool;

    public function submitToKitchen(
        int $restaurantId,
        int $orderId,
        int $warehouseId
    ): Order;

    public function cancelOrder(
        int $restaurantId,
        int $orderId,
        ?string $reason = null
    ): Order;
}