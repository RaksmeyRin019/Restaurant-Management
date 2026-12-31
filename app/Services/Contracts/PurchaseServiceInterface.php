<?php

namespace App\Services\Contracts;

use App\Models\Purchase;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PurchaseServiceInterface
{
    public function getPurchases(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getPurchase(
        int $restaurantId,
        int $purchaseId
    ): Purchase;

    public function createPurchase(
        int $restaurantId,
        array $data
    ): Purchase;

    public function updatePurchase(
        int $restaurantId,
        int $purchaseId,
        array $data
    ): Purchase;

    public function deletePurchase(
        int $restaurantId,
        int $purchaseId
    ): bool;

    public function submitPurchase(int $restaurantId, int $purchaseId): Purchase;

    public function approvePurchase(int $restaurantId, int $purchaseId): Purchase;

    public function returnPurchaseForRevision(int $restaurantId, int $purchaseId): Purchase;

    public function cancelPurchase(int $restaurantId, int $purchaseId): Purchase;

}