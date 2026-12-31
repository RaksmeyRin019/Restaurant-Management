<?php

namespace App\Repositories\Eloquent;

use App\Models\InventoryItem;
use App\Repositories\Interfaces\LowStockAlertRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class LowStockAlertRepository implements LowStockAlertRepositoryInterface
{
    private function baseQuery(
        int $restaurantId,
        ?array $branchIds = null
    ): Builder {
        return InventoryItem::query()
            ->with([
                'ingredient',
                'unit',
                'stocks.warehouse.branch',
            ])
            ->where('restaurant_id', $restaurantId)
            ->whereNotNull('ingredient_id')
            ->whereHas('ingredient', function ($query) {
                $query->where('status', 'active')
                    ->where('minimum_stock', '>', 0);
            })
            ->whereHas('stocks', function ($query) use ($branchIds) {
                $query->whereHas('warehouse', function ($warehouseQuery) use ($branchIds) {
                    $warehouseQuery->where('status', 'active')
                        ->whereHas('branch', function ($branchQuery) use ($branchIds) {
                            $branchQuery->where('status', 'active');

                            if ($branchIds !== null) {
                                $branchQuery->whereIn('id', $branchIds);
                            }
                        });
                });
            })
            ->where('is_active', true);
    }

    private function applyFilters(
        Builder $query,
        array $filters
    ): Builder {
        if (!empty($filters['branch_id'])) {
            $query->whereHas('stocks.warehouse', function ($warehouseQuery) use ($filters) {
                $warehouseQuery->where('branch_id', $filters['branch_id']);
            });
        }

        if (!empty($filters['warehouse_id'])) {
            $query->whereHas('stocks', function ($stockQuery) use ($filters) {
                $stockQuery->where('warehouse_id', $filters['warehouse_id']);
            });
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('name', 'like', "%{$search}%")
                    ->orWhereHas('ingredient', function ($ingredientQuery) use ($search) {
                        $ingredientQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }

    public function paginateLowStockAlerts(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->baseQuery($restaurantId, $branchIds);

        $this->applyFilters($query, $filters);

        return $query
            ->whereHas('stocks', function ($stockQuery) {
                $stockQuery->whereColumn(
                    'inventory_stocks.quantity',
                    '<=',
                    'inventory_items.id'
                );
            })
            ->latest('inventory_items.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countLowStockAlerts(
        int $restaurantId,
        ?array $branchIds = null
    ): int {
        return $this->baseQuery($restaurantId, $branchIds)
            ->whereHas('stocks', function ($stockQuery) {
                $stockQuery->whereRaw(
                    'inventory_stocks.quantity <= (
                        SELECT ingredients.minimum_stock
                        FROM ingredients
                        WHERE ingredients.id = inventory_items.ingredient_id
                    )'
                );
            })
            ->count();
    }

    public function countOutOfStockAlerts(
        int $restaurantId,
        ?array $branchIds = null
    ): int {
        return $this->baseQuery($restaurantId, $branchIds)
            ->whereHas('stocks', function ($stockQuery) {
                $stockQuery->where('quantity', '<=', 0);
            })
            ->count();
    }
}
