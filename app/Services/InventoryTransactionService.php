<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use App\Models\Warehouse;
use App\Repositories\Contracts\InventoryStockRepositoryInterface;
use App\Repositories\Contracts\InventoryTransactionRepositoryInterface;
use App\Services\Contracts\InventoryTransactionServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryTransactionService implements InventoryTransactionServiceInterface
{
    public function __construct(
        private readonly InventoryTransactionRepositoryInterface $transactionRepository,
        private readonly InventoryStockRepositoryInterface $stockRepository
    ) {}

    public function getTransactions(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->transactionRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getTransactionsByWarehouse(
        int $restaurantId,
        int $warehouseId
    ): Collection {
        $this->ensureWarehouseBelongsToRestaurant(
            $restaurantId,
            $warehouseId
        );

        return $this->transactionRepository->getByWarehouse(
            $restaurantId,
            $warehouseId
        );
    }

    public function getTransactionsByInventoryItem(
        int $restaurantId,
        int $inventoryItemId
    ): Collection {
        $this->ensureInventoryItemBelongsToRestaurant(
            $restaurantId,
            $inventoryItemId
        );

        return $this->transactionRepository->getByInventoryItem(
            $restaurantId,
            $inventoryItemId
        );
    }

    public function getTransaction(
        int $restaurantId,
        int $transactionId
    ): InventoryTransaction {
        return $this->transactionRepository->findById(
            $restaurantId,
            $transactionId
        );
    }

    /**
     * Record incoming stock and update weighted average cost.
     *
     * Stock balance updates and transaction ledger creation
     * are performed atomically.
     */
    public function recordStockIn(
        int $restaurantId,
        int $warehouseId,
        int $inventoryItemId,
        float $quantity,
        float $unitCost,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null
    ): InventoryTransaction {

        // Validate original quantity before rounding.
        $this->validateQuantity($quantity);

        // Validate unit cost.
        if (!is_finite($unitCost) || $unitCost < 0) {
            throw ValidationException::withMessages([
                'unit_cost' => 'Unit cost must be a finite, non-negative value.',
            ]);
        }

        // Normalize values to database precision.
        $quantity = round($quantity, 4);
        $unitCost = round($unitCost, 4);

        // Prevent values that become zero after rounding.
        $this->validateQuantity($quantity);

        return DB::transaction(function () use (
            $restaurantId,
            $warehouseId,
            $inventoryItemId,
            $quantity,
            $unitCost,
            $referenceType,
            $referenceId,
            $notes
        ) {
            // Lock and validate inventory item and warehouse.
            [$item, $warehouse] = $this->lockAndValidateResources(
                $restaurantId,
                $warehouseId,
                $inventoryItemId
            );

            // Lock existing stock balance.
            $stock = $this->stockRepository
                ->findByWarehouseAndItemForUpdate(
                    $warehouse->id,
                    $item->id
                );

            $oldQuantity = (float) ($stock?->quantity ?? 0);
            $oldAverageCost = (float) ($stock?->average_cost ?? 0);

            // Calculate new stock quantity.
            $newQuantity = round(
                $oldQuantity + $quantity,
                4
            );

            // Calculate weighted average cost.
            $newAverageCost = $newQuantity > 0
                ? (
                    ($oldQuantity * $oldAverageCost)
                    + ($quantity * $unitCost)
                ) / $newQuantity
                : $unitCost;

            // Save updated stock balance.
            $this->saveStockBalance(
                $stock,
                $warehouse->id,
                $item->id,
                $newQuantity,
                round($newAverageCost, 4)
            );

            // Create immutable stock-in transaction.
            return $this->transactionRepository->create([
                'warehouse_id' => $warehouse->id,
                'inventory_item_id' => $item->id,
                'transaction_type' => 'stock_in',
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);
        });
    }

    /**
     * Record outgoing stock and prevent negative inventory.
     *
     * Stock balance updates and transaction ledger creation
     * are performed atomically.
     */
    public function recordStockOut(
        int $restaurantId,
        int $warehouseId,
        int $inventoryItemId,
        float $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null
    ): InventoryTransaction {

        // Validate original quantity before rounding.
        $this->validateQuantity($quantity);

        // Normalize quantity to database precision.
        $quantity = round($quantity, 4);

        // Prevent values that become zero after rounding.
        $this->validateQuantity($quantity);

        return DB::transaction(function () use (
            $restaurantId,
            $warehouseId,
            $inventoryItemId,
            $quantity,
            $referenceType,
            $referenceId,
            $notes
        ) {
            // Lock and validate inventory item and warehouse.
            [$item, $warehouse] = $this->lockAndValidateResources(
                $restaurantId,
                $warehouseId,
                $inventoryItemId
            );

            // Lock existing stock balance.
            $stock = $this->stockRepository
                ->findByWarehouseAndItemForUpdate(
                    $warehouse->id,
                    $item->id
                );

            // Prevent negative inventory.
            if (!$stock || (float) $stock->quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient stock in the selected warehouse.',
                ]);
            }

            $currentQuantity = (float) $stock->quantity;
            $averageCost = (float) $stock->average_cost;

            $newQuantity = round(
                $currentQuantity - $quantity,
                4
            );

            // Update stock balance.
            $this->stockRepository->update(
                $stock,
                [
                    'quantity' => $newQuantity,
                    'average_cost' => round($averageCost, 4),
                ]
            );

            // Create immutable stock-out transaction.
            return $this->transactionRepository->create([
                'warehouse_id' => $warehouse->id,
                'inventory_item_id' => $item->id,
                'transaction_type' => 'stock_out',
                'quantity' => -$quantity,
                'unit_cost' => round($averageCost, 4),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);
        });
    }

    /**
     * Lock and validate inventory resources.
     */
    private function lockAndValidateResources(
        int $restaurantId,
        int $warehouseId,
        int $inventoryItemId
    ): array {
        // Lock inventory item to serialize stock operations.
        $item = InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->lockForUpdate()
            ->findOrFail($inventoryItemId);

        if (!$item->is_active) {
            throw ValidationException::withMessages([
                'inventory_item_id' => 'This inventory item is inactive.',
            ]);
        }

        // Lock warehouse and verify restaurant and branch ownership.
        $warehouse = Warehouse::query()
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->lockForUpdate()
            ->findOrFail($warehouseId);

        if ($warehouse->status !== 'active') {
            throw ValidationException::withMessages([
                'warehouse_id' => 'This warehouse is inactive.',
            ]);
        }

        return [$item, $warehouse];
    }

    /**
     * Save or create the warehouse stock balance.
     */
    private function saveStockBalance(
        ?InventoryStock $stock,
        int $warehouseId,
        int $inventoryItemId,
        float $quantity,
        float $averageCost
    ): InventoryStock {
        if ($stock) {
            return $this->stockRepository->update(
                $stock,
                [
                    'quantity' => $quantity,
                    'average_cost' => $averageCost,
                ]
            );
        }

        return $this->stockRepository->create([
            'warehouse_id' => $warehouseId,
            'inventory_item_id' => $inventoryItemId,
            'quantity' => $quantity,
            'average_cost' => $averageCost,
        ]);
    }

    /**
     * Validate a positive finite quantity.
     */
    private function validateQuantity(float $quantity): void
    {
        if (!is_finite($quantity) || $quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be a finite value greater than zero.',
            ]);
        }
    }

    /**
     * Ensure warehouse belongs to the restaurant.
     */
    private function ensureWarehouseBelongsToRestaurant(
        int $restaurantId,
        int $warehouseId
    ): Warehouse {
        return Warehouse::query()
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->findOrFail($warehouseId);
    }

    /**
     * Ensure inventory item belongs to the restaurant.
     */
    private function ensureInventoryItemBelongsToRestaurant(
        int $restaurantId,
        int $inventoryItemId
    ): InventoryItem {
        return InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($inventoryItemId);
    }
}
