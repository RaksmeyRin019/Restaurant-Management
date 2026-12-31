<?php

namespace App\Repositories\Eloquent;

use App\Models\Order;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Order::query()
            ->with([
                'branch',
                'restaurantTable',
                'tableSession',
                'creator',
                'items.addOns',
            ])
            ->where('restaurant_id', $restaurantId);

        $this->applyBranchScope($query, $branchIds);
        $this->applyFilters($query, $filters);

        return $query
            ->latest('ordered_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $orderId
    ): ?Order {
        return Order::query()
            ->with([
                'restaurant',
                'branch',
                'restaurantTable',
                'tableSession',
                'creator',
                'items.product',
                'items.variation',
                'items.addOns.addOn',
                'items.kitchenItems.assignedUser',
                'payments.transactions',
            ])
            ->where('restaurant_id', $restaurantId)
            ->whereKey($orderId)
            ->first();
    }

    public function findByIdForUpdate(
        int $restaurantId,
        int $orderId
    ): ?Order {
        return Order::query()
            ->where('restaurant_id', $restaurantId)
            ->whereKey($orderId)
            ->lockForUpdate()
            ->first();
    }

    public function create(array $data): Order
    {
        return Order::create($data);
    }

    public function update(
        Order $order,
        array $data
    ): Order {
        $order->update($data);

        return $order->refresh();
    }

    private function applyBranchScope(
        Builder $query,
        ?array $branchIds
    ): void {
        if ($branchIds === null) {
            return;
        }

        $query->whereIn('branch_id', $branchIds);
    }

    private function applyFilters(
        Builder $query,
        array $filters
    ): void {
        if (!empty($filters['branch_id'])) {
            $query->where(
                'branch_id',
                $filters['branch_id']
            );
        }

        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        if (!empty($filters['order_type'])) {
            $query->where(
                'order_type',
                $filters['order_type']
            );
        }

        if (!empty($filters['order_source'])) {
            $query->where(
                'order_source',
                $filters['order_source']
            );
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'ordered_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'ordered_at',
                '<=',
                $filters['date_to']
            );
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery
                    ->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhereHas('restaurantTable', function (Builder $tableQuery) use ($search) {
                        $tableQuery->where('table_number', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }
    }
}
