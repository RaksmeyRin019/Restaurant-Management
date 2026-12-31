<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\Warehouse;
use App\Repositories\Contracts\InventoryStockRepositoryInterface;
use App\Services\Contracts\InventoryStockServiceInterface;
use App\Services\Contracts\InventoryTransactionServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryStockService implements InventoryStockServiceInterface
{
    public function __construct(
        private readonly InventoryStockRepositoryInterface $inventoryStockRepository,
        private readonly InventoryTransactionServiceInterface $transactionService
    ) {}

    public function getInventoryStocks(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->inventoryStockRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getStocksByWarehouse(
        int $restaurantId,
        int $warehouseId
    ): Collection {
        $this->ensureWarehouseBelongsToRestaurant(
            $restaurantId,
            $warehouseId
        );

        return $this->inventoryStockRepository->getByWarehouse(
            $restaurantId,
            $warehouseId
        );
    }

    public function getInventoryStock(
        int $restaurantId,
        int $stockId
    ): InventoryStock {
        return $this->inventoryStockRepository->findById(
            $restaurantId,
            $stockId
        );
    }

    public function getStockByWarehouseAndItem(
        int $warehouseId,
        int $inventoryItemId
    ): ?InventoryStock {
        return $this->inventoryStockRepository->findByWarehouseAndItem(
            $warehouseId,
            $inventoryItemId
        );
    }

    /**
     * Receive stock through the inventory transaction service.
     *
     * The transaction service updates stock balances,
     * calculates weighted average cost, and records
     * the stock movement in the inventory ledger.
     */
    public function receiveStock(
        int $restaurantId,
        int $warehouseId,
        int $inventoryItemId,
        float $quantity,
        float $unitCost
    ): InventoryStock {
        $this->transactionService->recordStockIn(
            restaurantId: $restaurantId,
            warehouseId: $warehouseId,
            inventoryItemId: $inventoryItemId,
            quantity: $quantity,
            unitCost: $unitCost,
            referenceType: 'manual_receipt',
            referenceId: null,
            notes: 'Stock received'
        );

        $stock = $this->inventoryStockRepository->findByWarehouseAndItem(
            $warehouseId,
            $inventoryItemId
        );

        if (!$stock) {
            throw new \RuntimeException(
                'Inventory stock could not be retrieved after receiving.'
            );
        }

        return $stock;
    }

    public function getTotalStockQuantity(
        int $restaurantId,
        int $inventoryItemId
    ): float {
        $inventoryItem = InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($inventoryItemId);

        return (float) InventoryStock::query()
            ->where('inventory_item_id', $inventoryItem->id)
            ->whereHas('warehouse.branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->sum('quantity');
    }

    private function ensureWarehouseBelongsToRestaurant(
        int $restaurantId,
        int $warehouseId
    ): Warehouse {
        return Warehouse::query()
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->findOrFail($warehouseId);
    }
}