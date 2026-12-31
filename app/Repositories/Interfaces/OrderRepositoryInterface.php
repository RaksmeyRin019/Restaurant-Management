<?php

namespace App\Repositories\Interfaces;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $orderId
    ): ?Order;

    public function findByIdForUpdate(
        int $restaurantId,
        int $orderId
    ): ?Order;

    public function create(array $data): Order;

    public function update(
        Order $order,
        array $data
    ): Order;
}
