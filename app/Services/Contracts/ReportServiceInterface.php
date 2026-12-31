<?php

namespace App\Services\Contracts;

interface ReportServiceInterface
{
    /**
     * Get all dashboard reports.
     */
    public function getDashboardReports(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;
}
