<?php

namespace App\Repositories\Contracts\Frontend;

use App\Models\Cart;

interface CartRepositoryInterface
{
    public function findActiveCart(
        int $restaurantId,
        int $branchId,
        string $sessionId,
        ?int $customerId = null
    ): ?Cart;

    public function create(array $data): Cart;

    public function findActiveCartForUpdate(
        int $cartId,
        int $restaurantId,
        int $branchId
    ): ?Cart;

    public function findByIdWithItems(
        int $cartId,
        int $restaurantId,
        int $branchId
    ): ?Cart;
}
