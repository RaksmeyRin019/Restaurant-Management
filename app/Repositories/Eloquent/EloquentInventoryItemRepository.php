<?php

namespace App\Repositories\Eloquent;

use App\Models\InventoryItem;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;

class EloquentInventoryItemRepository implements InventoryItemRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return InventoryItem::query()
            ->with([
                'ingredient',
                'productVariation.product',
                'unit',
            ])
            ->where('restaurant_id', $restaurantId)
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhereHas('ingredient', function (Builder $ingredientQuery) use ($search) {
                            $ingredientQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        })
                        ->orWhereHas('productVariation', function (Builder $variationQuery) use ($search) {
                            $variationQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['item_type'] ?? null, function (Builder $query, $itemType) {
                $query->where('item_type', $itemType);
            })
            ->when(
                array_key_exists('is_active', $filters)
                    && $filters['is_active'] !== null
                    && $filters['is_active'] !== '',
                function (Builder $query) use ($filters) {
                    $query->where('is_active', $filters['is_active']);
                }
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getActiveByRestaurant(
        int $restaurantId
    ): Collection {
        return InventoryItem::query()
            ->with(['ingredient', 'productVariation', 'unit'])
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function findById(
        int $restaurantId,
        int $inventoryItemId
    ): InventoryItem {
        return InventoryItem::query()
            ->with([
                'ingredient',
                'productVariation.product',
                'unit',
                'stocks.warehouse',
            ])
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($inventoryItemId);
    }

    public function create(array $data): InventoryItem
    {
        $inventoryItem = InventoryItem::create($data);

        return $inventoryItem->load([
            'ingredient',
            'productVariation.product',
            'unit',
        ]);
    }

    public function update(
        int $restaurantId,
        int $inventoryItemId,
        array $data
    ): InventoryItem {
        $inventoryItem = InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($inventoryItemId);

        $inventoryItem->update($data);

        return $inventoryItem->fresh([
            'ingredient',
            'productVariation.product',
            'unit',
        ]);
    }

    public function delete(
        int $restaurantId,
        int $inventoryItemId
    ): bool {
        $inventoryItem = InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($inventoryItemId);

        return (bool) $inventoryItem->delete();
    }

    public function sourceExists(
        int $restaurantId,
        ?int $ingredientId = null,
        ?int $productVariationId = null,
        ?int $ignoreId = null
    ): bool {
        return InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->when(
                $ingredientId !== null,
                fn (Builder $query) => $query->where('ingredient_id', $ingredientId)
            )
            ->when(
                $productVariationId !== null,
                fn (Builder $query) => $query->where('product_variation_id', $productVariationId)
            )
            ->when(
                $ignoreId !== null,
                fn (Builder $query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    public function hasStocks(int $inventoryItemId): bool
    {
        return InventoryItem::query()
            ->whereKey($inventoryItemId)
            ->whereHas('stocks')
            ->exists();
    }

    public function hasTransactions(int $inventoryItemId): bool
    {
        return InventoryItem::query()
            ->whereKey($inventoryItemId)
            ->whereHas('transactions')
            ->exists();
    }

    public function hasAdjustmentHistory(int $inventoryItemId): bool
    {
        return InventoryItem::query()
            ->whereKey($inventoryItemId)
            ->whereHas('stockAdjustmentItems')
            ->exists();
    }

    public function hasTransferHistory(int $inventoryItemId): bool
    {
        return InventoryItem::query()
            ->whereKey($inventoryItemId)
            ->whereHas('stockTransferItems')
            ->exists();
    }

    public function findByIdForUpdate(
        int $restaurantId,
        int $inventoryItemId
    ): InventoryItem {
        return InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->lockForUpdate()
            ->findOrFail($inventoryItemId);
    }
}
