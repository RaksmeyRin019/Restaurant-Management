<?php

namespace App\Services\Contracts;

use App\Models\StockAdjustment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface StockAdjustmentServiceInterface
{
    public function getAdjustments(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAdjustment(
        int $restaurantId,
        int $adjustmentId
    ): StockAdjustment;

    public function createAdjustment(
        int $restaurantId,
        array $data
    ): StockAdjustment;

    public function updateAdjustment(
        int $restaurantId,
        int $adjustmentId,
        array $data
    ): StockAdjustment;

    public function deleteAdjustment(
        int $restaurantId,
        int $adjustmentId
    ): bool;

    public function approveAdjustment(
        int $restaurantId,
        int $adjustmentId
    ): StockAdjustment;
}
