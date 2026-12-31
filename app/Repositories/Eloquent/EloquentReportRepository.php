<?php

namespace App\Repositories\Eloquent;

use App\Models\Order;
use App\Repositories\Contracts\ReportRepositoryInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class EloquentReportRepository implements ReportRepositoryInterface
{

    public function getSalesSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $query = Order::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'completed');

        $this->applyOrderBranchScope($query, $branchIds);
        $this->applyDateFilters($query, 'ordered_at', $filters);

        return $query
            ->selectRaw('
                currency,
                COUNT(*) as total_orders,
                SUM(subtotal) as subtotal,
                SUM(discount_amount) as total_discount,
                SUM(tax_amount) as total_tax,
                SUM(service_charge) as total_service_charge,
                SUM(grand_total) as total_sales
            ')
            ->groupBy('currency')
            ->orderBy('currency')
            ->get()
            ->toArray();
    }

    public function getOrderStatusSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $query = Order::query()
            ->where('restaurant_id', $restaurantId);

        $this->applyOrderBranchScope($query, $branchIds);
        $this->applyDateFilters($query, 'ordered_at', $filters);

        return $query
            ->selectRaw('
                status,
                currency,
                COUNT(*) as total_orders,
                SUM(grand_total) as total_amount
            ')
            ->groupBy('status', 'currency')
            ->orderBy('status')
            ->orderBy('currency')
            ->get()
            ->toArray();
    }

    public function getSalesByBranch(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $query = DB::table('orders')
            ->join('branches', 'branches.id', '=', 'orders.branch_id')
            ->where('orders.restaurant_id', $restaurantId)
            ->whereNull('orders.deleted_at')
            ->where('orders.status', 'completed');

        $this->applyBranchScope($query, 'orders.branch_id', $branchIds);
        $this->applyDateFilters($query, 'orders.ordered_at', $filters);

        return $query
            ->selectRaw('
                branches.id as branch_id,
                branches.name as branch_name,
                orders.currency,
                COUNT(orders.id) as total_orders,
                SUM(orders.grand_total) as total_sales
            ')
            ->groupBy(
                'branches.id',
                'branches.name',
                'orders.currency'
            )
            ->orderBy('branches.name')
            ->orderBy('orders.currency')
            ->get()
            ->toArray();
    }

    public function getTopProducts(
        int $restaurantId,
        ?array $branchIds,
        array $filters = [],
        int $limit = 10
    ): array {
        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.restaurant_id', $restaurantId)
            ->whereNull('orders.deleted_at')
            ->where('orders.status', 'completed');

        $this->applyBranchScope($query, 'orders.branch_id', $branchIds);
        $this->applyDateFilters($query, 'orders.ordered_at', $filters);

        return $query
            ->selectRaw('
                order_items.product_name,
                order_items.variation_name,
                order_items.product_sku,
                orders.currency,
                COUNT(DISTINCT orders.id) as order_count,
                SUM(order_items.quantity) as total_quantity,
                SUM(order_items.line_total) as total_sales
            ')
            ->groupBy(
                'order_items.product_name',
                'order_items.variation_name',
                'order_items.product_sku',
                'orders.currency'
            )
            ->orderByDesc('total_quantity')
            ->limit(max(1, min($limit, 100)))
            ->get()
            ->toArray();
    }

    public function getPaymentSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $query = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.restaurant_id', $restaurantId)
            ->whereNull('orders.deleted_at')
            ->where('payments.paid_amount', '>', 0);

        $this->applyBranchScope($query, 'orders.branch_id', $branchIds);
        $this->applyDateFilters($query, 'payments.paid_at', $filters);

        return $query
            ->selectRaw('
                payments.payment_method,
                payments.status,
                payments.currency,
                COUNT(payments.id) as total_payments,
                SUM(payments.amount) as total_amount,
                SUM(payments.paid_amount) as total_paid,
                SUM(payments.refunded_amount) as total_refunded
            ')
            ->groupBy(
                'payments.payment_method',
                'payments.status',
                'payments.currency'
            )
            ->orderBy('payments.payment_method')
            ->orderBy('payments.currency')
            ->get()
            ->toArray();
    }

    public function getRefundSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $query = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.restaurant_id', $restaurantId)
            ->whereNull('orders.deleted_at')
            ->where('payments.refunded_amount', '>', 0);

        $this->applyBranchScope($query, 'orders.branch_id', $branchIds);
        $this->applyDateFilters($query, 'orders.ordered_at', $filters);

        return $query
            ->selectRaw('
                payments.currency,
                COUNT(payments.id) as refunded_payment_count,
                SUM(payments.refunded_amount) as total_refunded
            ')
            ->groupBy('payments.currency')
            ->orderBy('payments.currency')
            ->get()
            ->toArray();
    }

    public function getInventoryValuation(
        int $restaurantId,
        ?array $branchIds
    ): array {
        $query = DB::table('inventory_stocks')
            ->join(
                'warehouses',
                'warehouses.id',
                '=',
                'inventory_stocks.warehouse_id'
            )
            ->join(
                'branches',
                'branches.id',
                '=',
                'warehouses.branch_id'
            )
            ->where('branches.restaurant_id', $restaurantId)
            ->whereNull('warehouses.deleted_at')
            ->whereNull('branches.deleted_at');

        $this->applyBranchScope($query, 'warehouses.branch_id', $branchIds);

        return $query
            ->selectRaw('
                branches.id as branch_id,
                branches.name as branch_name,
                warehouses.id as warehouse_id,
                warehouses.name as warehouse_name,
                COUNT(inventory_stocks.id) as inventory_item_count,
                SUM(inventory_stocks.quantity) as total_quantity,
                SUM(
                    inventory_stocks.quantity *
                    inventory_stocks.average_cost
                ) as total_valuation
            ')
            ->groupBy(
                'branches.id',
                'branches.name',
                'warehouses.id',
                'warehouses.name'
            )
            ->orderBy('branches.name')
            ->orderBy('warehouses.name')
            ->get()
            ->toArray();
    }

    public function getInventoryMovementSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $query = DB::table('inventory_transactions')
            ->join(
                'warehouses',
                'warehouses.id',
                '=',
                'inventory_transactions.warehouse_id'
            )
            ->join(
                'branches',
                'branches.id',
                '=',
                'warehouses.branch_id'
            )
            ->where('branches.restaurant_id', $restaurantId)
            ->whereNull('warehouses.deleted_at')
            ->whereNull('branches.deleted_at');

        $this->applyBranchScope($query, 'warehouses.branch_id', $branchIds);
        $this->applyDateFilters(
            $query,
            'inventory_transactions.created_at',
            $filters
        );

        return $query
            ->selectRaw('
                inventory_transactions.transaction_type,
                branches.id as branch_id,
                branches.name as branch_name,
                COUNT(inventory_transactions.id) as total_transactions,
                SUM(inventory_transactions.quantity) as net_quantity,
                SUM(
                    ABS(inventory_transactions.quantity) *
                    inventory_transactions.unit_cost
                ) as transaction_value
            ')
            ->groupBy(
                'inventory_transactions.transaction_type',
                'branches.id',
                'branches.name'
            )
            ->orderBy('branches.name')
            ->orderBy('inventory_transactions.transaction_type')
            ->get()
            ->toArray();
    }

    public function getPurchaseSummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $query = DB::table('purchases')
            ->where('restaurant_id', $restaurantId)
            ->whereNull('deleted_at');

        $this->applyBranchScope($query, 'branch_id', $branchIds);
        $this->applyDateFilters($query, 'purchase_date', $filters);

        return $query
            ->selectRaw('
                currency,
                status,
                COUNT(id) as total_purchases,
                SUM(subtotal) as subtotal,
                SUM(discount_amount) as total_discount,
                SUM(tax_amount) as total_tax,
                SUM(shipping_amount) as total_shipping,
                SUM(grand_total) as total_amount
            ')
            ->groupBy('currency', 'status')
            ->orderBy('currency')
            ->orderBy('status')
            ->get()
            ->toArray();
    }

    public function getActivitySummary(
        int $restaurantId,
        ?array $branchIds,
        array $filters = []
    ): array {
        $query = DB::table('activity_logs')
            ->where(function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            });

        $this->applyBranchScope($query, 'branch_id', $branchIds);
        $this->applyDateFilters($query, 'created_at', $filters);

        return $query
            ->selectRaw('
                module,
                action,
                COUNT(id) as total_activities
            ')
            ->groupBy('module', 'action')
            ->orderByDesc('total_activities')
            ->get()
            ->toArray();
    }

    private function applyOrderBranchScope(
        $query,
        ?array $branchIds
    ): void {
        if ($branchIds !== null) {
            $query->whereIn('branch_id', $branchIds);
        }
    }

    private function applyBranchScope(
        Builder $query,
        string $column,
        ?array $branchIds
    ): void {
        if ($branchIds !== null) {
            $query->whereIn($column, $branchIds);
        }
    }

    private function applyDateFilters(
        $query,
        string $column,
        array $filters
    ): void {
        if (!empty($filters['start_date'])) {
            $query->whereDate(
                $column,
                '>=',
                $filters['start_date']
            );
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate(
                $column,
                '<=',
                $filters['end_date']
            );
        }
    }
}
