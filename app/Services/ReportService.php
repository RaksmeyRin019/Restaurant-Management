<?php

namespace App\Services;

use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Services\Contracts\ReportServiceInterface;

class ReportService implements ReportServiceInterface
{
    public function __construct(
        protected ReportRepositoryInterface $reportRepository
    ) {}

    /**
     * Get all reports for the dashboard.
     */
    public function getDashboardReports(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $topProductsLimit = (int) ($filters['top_products_limit'] ?? 10);

        $topProductsLimit = max(
            1,
            min($topProductsLimit, 100)
        );

        return [
            'filters' => [
                'start_date' => $filters['start_date'] ?? null,
                'end_date' => $filters['end_date'] ?? null,
                'branch_id' => $filters['branch_id'] ?? null,
            ],

            'sales' => $this->reportRepository->getSalesSummary(
                $restaurantId,
                $branchIds,
                $filters
            ),

            'order_status' => $this->reportRepository->getOrderStatusSummary(
                $restaurantId,
                $branchIds,
                $filters
            ),

            'sales_by_branch' => $this->reportRepository->getSalesByBranch(
                $restaurantId,
                $branchIds,
                $filters
            ),

            'top_products' => $this->reportRepository->getTopProducts(
                $restaurantId,
                $branchIds,
                $filters,
                $topProductsLimit
            ),

            'payments' => $this->reportRepository->getPaymentSummary(
                $restaurantId,
                $branchIds,
                $filters
            ),

            'refunds' => $this->reportRepository->getRefundSummary(
                $restaurantId,
                $branchIds,
                $filters
            ),

            'inventory_valuation' => $this->reportRepository->getInventoryValuation(
                $restaurantId,
                $branchIds
            ),

            'inventory_movements' => $this->reportRepository->getInventoryMovementSummary(
                $restaurantId,
                $branchIds,
                $filters
            ),

            'purchases' => $this->reportRepository->getPurchaseSummary(
                $restaurantId,
                $branchIds,
                $filters
            ),

            'activities' => $this->reportRepository->getActivitySummary(
                $restaurantId,
                $branchIds,
                $filters
            ),
        ];
    }
}
