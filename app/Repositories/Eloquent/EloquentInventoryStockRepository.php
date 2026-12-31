<?php

namespace App\Repositories\Eloquent;

use App\Models\InventoryStock;
use App\Repositories\Contracts\InventoryStockRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentInventoryStockRepository implements InventoryStockRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return InventoryStock::query()
            ->with([
                'warehouse.branch',
                'inventoryItem.ingredient',
                'inventoryItem.productVariation.product',
                'inventoryItem.unit',
            ])
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->when(
                array_key_exists('branch_ids', $filters),
                function (Builder $query) use ($filters) {
                    $query->whereHas('warehouse', function (Builder $warehouseQuery) use ($filters) {
                        $warehouseQuery->whereIn(
                            'branch_id',
                            $filters['branch_ids']
                        );
                    });
                }
            )
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery
                        ->whereHas('inventoryItem', function (Builder $itemQuery) use ($search) {
                            $itemQuery->where('name', 'like', "%{$search}%")
                                ->orWhereHas('ingredient', function (Builder $ingredientQuery) use ($search) {
                                    $ingredientQuery->where('name', 'like', "%{$search}%");
                                })
                                ->orWhereHas('productVariation', function (Builder $variationQuery) use ($search) {
                                    $variationQuery->where('name', 'like', "%{$search}%");
                                });
                        })
                        ->orWhereHas('warehouse', function (Builder $warehouseQuery) use ($search) {
                            $warehouseQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('warehouse_code', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                isset($filters['warehouse_id']) && $filters['warehouse_id'] !== '',
                fn (Builder $query) => $query->where(
                    'warehouse_id',
                    $filters['warehouse_id']
                )
            )
            ->when(
                isset($filters['inventory_item_id']) && $filters['inventory_item_id'] !== '',
                fn (Builder $query) => $query->where(
                    'inventory_item_id',
                    $filters['inventory_item_id']
                )
            )
            ->when(
                isset($filters['stock_status']) && $filters['stock_status'] !== '',
                function (Builder $query) use ($filters) {
                    if ($filters['stock_status'] === 'zero') {
                        $query->where('quantity', '<=', 0);
                    } elseif ($filters['stock_status'] === 'positive') {
                        $query->where('quantity', '>', 0);
                    }
                }
            )
            ->orderBy('warehouse_id')
            ->orderBy('inventory_item_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getByWarehouse(
        int $restaurantId,
        int $warehouseId
    ): Collection {
        return InventoryStock::query()
            ->with([
                'warehouse.branch',
                'inventoryItem.ingredient',
                'inventoryItem.productVariation.product',
                'inventoryItem.unit',
            ])
            ->where('warehouse_id', $warehouseId)
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->orderBy('inventory_item_id')
            ->get();
    }

    public function findById(
        int $restaurantId,
        int $stockId
    ): InventoryStock {
        return InventoryStock::query()
            ->with([
                'warehouse.branch',
                'inventoryItem.ingredient',
                'inventoryItem.productVariation.product',
                'inventoryItem.unit',
            ])
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->findOrFail($stockId);
    }

    public function findByWarehouseAndItem(
        int $warehouseId,
        int $inventoryItemId
    ): ?InventoryStock {
        return InventoryStock::query()
            ->with([
                'warehouse.branch',
                'inventoryItem.ingredient',
                'inventoryItem.productVariation.product',
                'inventoryItem.unit',
            ])
            ->where('warehouse_id', $warehouseId)
            ->where('inventory_item_id', $inventoryItemId)
            ->first();
    }

    public function findByWarehouseAndItemForUpdate(
        int $warehouseId,
        int $inventoryItemId
    ): ?InventoryStock {
        return InventoryStock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('inventory_item_id', $inventoryItemId)
            ->lockForUpdate()
            ->first();
    }

    public function create(array $data): InventoryStock
    {
        return InventoryStock::create($data);
    }

    public function update(
        InventoryStock $inventoryStock,
        array $data
    ): InventoryStock {
        $inventoryStock->update($data);

        return $inventoryStock->refresh();
    }
}
