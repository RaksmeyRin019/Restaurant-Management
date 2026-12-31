<?php

namespace App\Repositories\Eloquent;

use App\Models\KitchenOrderItem;
use App\Repositories\Interfaces\KitchenOrderItemRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentKitchenOrderItemRepository implements KitchenOrderItemRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 20
    ): LengthAwarePaginator {
        $query = KitchenOrderItem::query()
            ->with([
                'assignedUser',
                'orderItem.product',
                'orderItem.variation',
                'orderItem.addOns.addOn',
                'orderItem.order.branch',
                'orderItem.order.restaurantTable',
            ])
            ->whereHas('orderItem.order', function (Builder $orderQuery) use ($restaurantId) {
                $orderQuery->where('restaurant_id', $restaurantId)
                    ->whereNotIn('status', [
                        'draft',
                        'cancelled',
                        'completed',
                    ]);
            });

        $this->applyBranchScope($query, $branchIds);
        $this->applyFilters($query, $filters);

        return $query
            ->orderByDesc('priority')
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $kitchenItemId,
        ?array $branchIds = null
    ): ?KitchenOrderItem {
        $query = KitchenOrderItem::query()
            ->with([
                'assignedUser',
                'orderItem.product',
                'orderItem.variation',
                'orderItem.addOns.addOn',
                'orderItem.order.branch',
                'orderItem.order.restaurantTable',
            ])
            ->whereKey($kitchenItemId)
            ->whereHas('orderItem.order', function (Builder $orderQuery) use ($restaurantId) {
                $orderQuery->where('restaurant_id', $restaurantId);
            });

        $this->applyBranchScope($query, $branchIds);

        return $query->first();
    }

    public function findByIdForUpdate(
        int $restaurantId,
        int $kitchenItemId,
        ?array $branchIds = null
    ): ?KitchenOrderItem {
        $query = KitchenOrderItem::query()
            ->whereKey($kitchenItemId)
            ->whereHas('orderItem.order', function (Builder $orderQuery) use ($restaurantId) {
                $orderQuery->where('restaurant_id', $restaurantId);
            });

        $this->applyBranchScope($query, $branchIds);

        return $query
            ->lockForUpdate()
            ->first();
    }

    public function update(
        KitchenOrderItem $kitchenItem,
        array $data
    ): KitchenOrderItem {
        $kitchenItem->update($data);

        return $kitchenItem->refresh();
    }

    private function applyBranchScope(
        Builder $query,
        ?array $branchIds
    ): void {
        if ($branchIds === null) {
            return;
        }

        $query->whereHas('orderItem.order', function (Builder $orderQuery) use ($branchIds) {
            $orderQuery->whereIn('branch_id', $branchIds);
        });
    }

    private function applyFilters(
        Builder $query,
        array $filters
    ): void {
        if (!empty($filters['branch_id'])) {
            $query->whereHas('orderItem.order', function (Builder $orderQuery) use ($filters) {
                $orderQuery->where('branch_id', $filters['branch_id']);
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['order_type'])) {
            $query->whereHas('orderItem.order', function (Builder $orderQuery) use ($filters) {
                $orderQuery->where('order_type', $filters['order_type']);
            });
        }

        if (!empty($filters['order_source'])) {
            $query->whereHas('orderItem.order', function (Builder $orderQuery) use ($filters) {
                $orderQuery->where('order_source', $filters['order_source']);
            });
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery
                    ->whereHas('orderItem', function (Builder $itemQuery) use ($search) {
                        $itemQuery->where('product_name', 'like', "%{$search}%")
                            ->orWhere('variation_name', 'like', "%{$search}%")
                            ->orWhereHas('order', function (Builder $orderQuery) use ($search) {
                                $orderQuery->where('order_number', 'like', "%{$search}%")
                                    ->orWhere('customer_name', 'like', "%{$search}%")
                                    ->orWhereHas('restaurantTable', function (Builder $tableQuery) use ($search) {
                                        $tableQuery->where('table_number', 'like', "%{$search}%")
                                            ->orWhere('name', 'like', "%{$search}%");
                                    });
                            });
                    });
            });
        }
    }
}
