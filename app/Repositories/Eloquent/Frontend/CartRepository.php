<?php

namespace App\Repositories\Eloquent\Frontend;

use App\Models\Cart;
use App\Repositories\Contracts\Frontend\CartRepositoryInterface;

class CartRepository implements CartRepositoryInterface
{
    public function findActiveCart(
        int $restaurantId,
        int $branchId,
        string $sessionId,
        ?int $customerId = null
    ): ?Cart {
        return Cart::query()
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('session_id', $sessionId)
            ->where('status', 'active')
            ->when(
                $customerId !== null,
                fn ($query) => $query->where('customer_id', $customerId),
                fn ($query) => $query->whereNull('customer_id')
            )
            ->with(['items.addOns'])
            ->first();
    }

    public function create(array $data): Cart
    {
        return Cart::create($data);
    }

    public function findActiveCartForUpdate(
        int $cartId,
        int $restaurantId,
        int $branchId
    ): ?Cart {
        return Cart::query()
            ->where('id', $cartId)
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->with(['items.addOns'])
            ->lockForUpdate()
            ->first();
    }

    public function findByIdWithItems(
        int $cartId,
        int $restaurantId,
        int $branchId
    ): ?Cart {
        return Cart::query()
            ->where('id', $cartId)
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->with(['items.addOns'])
            ->first();
    }
}
