<?php

namespace App\Repositories\Eloquent;

use App\Models\InventoryTransaction;
use App\Repositories\Contracts\InventoryTransactionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentInventoryTransactionRepository implements InventoryTransactionRepositoryInterface
{

    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return InventoryTransaction::query()
            ->with([
                'warehouse.branch',
                'inventoryItem.ingredient',
                'inventoryItem.productVariation.product',
                'inventoryItem.unit',
                'creator',
            ])
            // Restaurant-level restriction.
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })

            // Branch-level access restriction.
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

            // Search.
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery
                        ->where('notes', 'like', "%{$search}%")
                        ->orWhere('transaction_type', 'like', "%{$search}%")
                        ->orWhere('reference_type', 'like', "%{$search}%")
                        ->orWhereHas('inventoryItem', function (Builder $itemQuery) use ($search) {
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

            // Warehouse filter.
            ->when(
                !empty($filters['warehouse_id']),
                fn (Builder $query) => $query->whereHas(
                    'warehouse',
                    fn (Builder $warehouseQuery) => $warehouseQuery
                        ->where('id', $filters['warehouse_id'])
                )
            )

            // Inventory item filter.
            ->when(
                !empty($filters['inventory_item_id']),
                fn (Builder $query) => $query->whereHas(
                    'inventoryItem',
                    fn (Builder $itemQuery) => $itemQuery
                        ->where('id', $filters['inventory_item_id'])
                )
            )

            // Transaction type filter.
            ->when(
                !empty($filters['transaction_type']),
                fn (Builder $query) => $query->where(
                    'transaction_type',
                    $filters['transaction_type']
                )
            )

            // Date filters.
            ->when(
                !empty($filters['date_from']),
                fn (Builder $query) => $query->whereDate(
                    'created_at',
                    '>=',
                    $filters['date_from']
                )
            )
            ->when(
                !empty($filters['date_to']),
                fn (Builder $query) => $query->whereDate(
                    'created_at',
                    '<=',
                    $filters['date_to']
                )
            )

            // Latest transactions first.
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getByWarehouse(
        int $restaurantId,
        int $warehouseId
    ): Collection {
        return InventoryTransaction::query()
            ->with([
                'warehouse.branch',
                'inventoryItem.ingredient',
                'inventoryItem.productVariation.product',
                'inventoryItem.unit',
                'creator',
            ])
            ->where('warehouse_id', $warehouseId)
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->latest('created_at')
            ->latest('id')
            ->get();
    }

    public function getByInventoryItem(
        int $restaurantId,
        int $inventoryItemId
    ): Collection {
        return InventoryTransaction::query()
            ->with([
                'warehouse.branch',
                'inventoryItem.ingredient',
                'inventoryItem.productVariation.product',
                'inventoryItem.unit',
                'creator',
            ])
            ->where('inventory_item_id', $inventoryItemId)
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->latest('created_at')
            ->latest('id')
            ->get();
    }

    public function findById(
        int $restaurantId,
        int $transactionId
    ): InventoryTransaction {
        return InventoryTransaction::query()
            ->with([
                'warehouse.branch',
                'inventoryItem.ingredient',
                'inventoryItem.productVariation.product',
                'inventoryItem.unit',
                'creator',
            ])
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->findOrFail($transactionId);
    }

    public function create(array $data): InventoryTransaction
    {
        return InventoryTransaction::create($data);
    }
}
