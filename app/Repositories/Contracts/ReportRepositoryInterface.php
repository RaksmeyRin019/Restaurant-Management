<?php

namespace App\Repositories\Contracts;

interface ReportRepositoryInterface
{
    /**
     * Get sales summary grouped by currency.
     */
    public function getSalesSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;

    /**
     * Get orders grouped by status.
     */
    public function getOrderStatusSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;

    /**
     * Get sales grouped by branch and currency.
     */
    public function getSalesByBranch(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;

    /**
     * Get top-selling products.
     */
    public function getTopProducts(
        int $restaurantId,
        ?array $branchIds,
        array $filters = [],
        int $limit = 10
    ): array;

    /**
     * Get payment summary grouped by method and currency.
     */
    public function getPaymentSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;

    /**
     * Get refund summary grouped by currency.
     */
    public function getRefundSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;

    /**
     * Get inventory valuation grouped by currency.
     */
    public function getInventoryValuation(
        int $restaurantId,
        ?array $branchIds
    ): array;

    /**
     * Get inventory movements grouped by transaction type.
     */
    public function getInventoryMovementSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;

    /**
     * Get purchasing summary grouped by currency.
     */
    public function getPurchaseSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;

    /**
     * Get activity summary grouped by module and action.
     */
    public function getActivitySummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array;
}
