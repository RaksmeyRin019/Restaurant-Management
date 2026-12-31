<?php

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface LowStockAlertRepositoryInterface
{
    public function paginateLowStockAlerts(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function countLowStockAlerts(
        int $restaurantId,
        ?array $branchIds = null
    ): int;

    public function countOutOfStockAlerts(
        int $restaurantId,
        ?array $branchIds = null
    ): int;
}
