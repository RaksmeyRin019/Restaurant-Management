<?php

namespace App\Repositories\Contracts;

use App\Models\Purchase;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PurchaseRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $purchaseId
    ): Purchase;

    public function create(array $data): Purchase;

    public function update(
        Purchase $purchase,
        array $data
    ): Purchase;

    public function delete(Purchase $purchase): bool;

    public function purchaseNumberExists(
        int $restaurantId,
        string $purchaseNumber,
        ?int $exceptId = null
    ): bool;
}