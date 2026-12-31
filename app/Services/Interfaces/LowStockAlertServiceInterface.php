<?php

namespace App\Services\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface LowStockAlertServiceInterface
{
    public function getLowStockAlerts(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function getLowStockCount(
        int $restaurantId,
        ?array $branchIds = null
    ): int;

    public function getOutOfStockCount(
        int $restaurantId,
        ?array $branchIds = null
    ): int;
}