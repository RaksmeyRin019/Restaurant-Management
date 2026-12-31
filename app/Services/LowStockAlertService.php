<?php

namespace App\Services;

use App\Repositories\Interfaces\LowStockAlertRepositoryInterface;
use App\Services\Interfaces\LowStockAlertServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LowStockAlertService implements LowStockAlertServiceInterface
{
    public function __construct(
        protected LowStockAlertRepositoryInterface $repository
    ) {}

    public function getLowStockAlerts(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->repository->paginateLowStockAlerts(
            $restaurantId,
            $filters,
            $branchIds,
            $perPage
        );
    }

    public function getLowStockCount(
        int $restaurantId,
        ?array $branchIds = null
    ): int {
        return $this->repository->countLowStockAlerts(
            $restaurantId,
            $branchIds
        );
    }

    public function getOutOfStockCount(
        int $restaurantId,
        ?array $branchIds = null
    ): int {
        return $this->repository->countOutOfStockAlerts(
            $restaurantId,
            $branchIds
        );
    }
}
