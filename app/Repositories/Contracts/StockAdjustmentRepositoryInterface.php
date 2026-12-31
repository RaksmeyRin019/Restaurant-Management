<?php

namespace App\Repositories\Contracts;

use App\Models\StockAdjustment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface StockAdjustmentRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $adjustmentId
    ): StockAdjustment;

    public function create(array $data): StockAdjustment;

    public function update(
        StockAdjustment $adjustment,
        array $data
    ): StockAdjustment;

    public function delete(StockAdjustment $adjustment): bool;

    public function adjustmentNumberExists(
        int $warehouseId,
        string $adjustmentNumber,
        ?int $exceptId = null
    ): bool;
}
