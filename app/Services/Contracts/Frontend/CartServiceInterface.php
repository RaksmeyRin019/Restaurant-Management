<?php

namespace App\Services\Contracts\Frontend;

use App\Models\Cart;

interface CartServiceInterface
{
    public function getOrCreateCart(): Cart;

    public function getCart(): ?Cart;

    public function addItem(array $data): Cart;

    public function updateItem(int $itemId, array $data): Cart;

    public function removeItem(int $itemId): Cart;

    public function clearCart(): void;

    public function getCartSummary(): array;
}