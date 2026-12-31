<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\Warehouse;
use App\Repositories\Contracts\StockAdjustmentRepositoryInterface;
use App\Services\Contracts\InventoryTransactionServiceInterface;
use App\Services\Contracts\StockAdjustmentServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService implements StockAdjustmentServiceInterface
{
    public function __construct(
        protected StockAdjustmentRepositoryInterface $adjustmentRepository,
        protected InventoryTransactionServiceInterface $transactionService
    ) {}

    public function getAdjustments(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->adjustmentRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getAdjustment(
        int $restaurantId,
        int $adjustmentId
    ): StockAdjustment {
        return $this->adjustmentRepository->findById(
            $restaurantId,
            $adjustmentId
        );
    }

    public function createAdjustment(
        int $restaurantId,
        array $data
    ): StockAdjustment {
        return DB::transaction(function () use ($restaurantId, $data) {

            $warehouse = $this->lockAndValidateWarehouse(
                $restaurantId,
                (int) $data['warehouse_id']
            );

            $adjustmentNumber = trim($data['adjustment_number']);

            if ($this->adjustmentRepository->adjustmentNumberExists(
                $warehouse->id,
                $adjustmentNumber
            )) {
                throw ValidationException::withMessages([
                    'adjustment_number' => 'This adjustment number already exists in this warehouse.',
                ]);
            }

            $items = $this->prepareItems(
                $restaurantId,
                $warehouse->id,
                $data['items']
            );

            $adjustment = $this->adjustmentRepository->create([
                'warehouse_id' => $warehouse->id,
                'adjustment_number' => $adjustmentNumber,
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'draft',
                'created_by' => Auth::id(),
                'approved_by' => null,
                'adjusted_at' => null,
            ]);

            $adjustment->items()->createMany($items);

            return $this->adjustmentRepository->findById(
                $restaurantId,
                $adjustment->id
            );
        });
    }

    public function updateAdjustment(
        int $restaurantId,
        int $adjustmentId,
        array $data
    ): StockAdjustment {
        return DB::transaction(function () use (
            $restaurantId,
            $adjustmentId,
            $data
        ) {

            $adjustment = $this->lockAdjustment(
                $restaurantId,
                $adjustmentId
            );

            $this->ensureDraft($adjustment);

            $warehouse = $this->lockAndValidateWarehouse(
                $restaurantId,
                (int) ($data['warehouse_id'] ?? $adjustment->warehouse_id)
            );

            $adjustmentNumber = trim(
                $data['adjustment_number'] ?? $adjustment->adjustment_number
            );

            if ($this->adjustmentRepository->adjustmentNumberExists(
                $warehouse->id,
                $adjustmentNumber,
                $adjustment->id
            )) {
                throw ValidationException::withMessages([
                    'adjustment_number' => 'This adjustment number already exists in this warehouse.',
                ]);
            }

            $existingItems = $adjustment->items()
                ->get()
                ->keyBy('inventory_item_id');

            $warehouseChanged = (int) $adjustment->warehouse_id !== (int) $warehouse->id;

            $items = $this->prepareItems(
                $restaurantId,
                $warehouse->id,
                $data['items'],
                $warehouseChanged ? collect() : $existingItems
            );

            $this->adjustmentRepository->update($adjustment, [
                'warehouse_id' => $warehouse->id,
                'adjustment_number' => $adjustmentNumber,
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $adjustment->items()->delete();
            $adjustment->items()->createMany($items);

            return $this->adjustmentRepository->findById(
                $restaurantId,
                $adjustment->id
            );
        });
    }

    public function deleteAdjustment(
        int $restaurantId,
        int $adjustmentId
    ): bool {
        return DB::transaction(function () use (
            $restaurantId,
            $adjustmentId
        ) {

            $adjustment = $this->lockAdjustment(
                $restaurantId,
                $adjustmentId
            );

            $this->ensureDraft($adjustment);

            $adjustment->items()->delete();

            return $this->adjustmentRepository->delete($adjustment);
        });
    }

    public function approveAdjustment(
        int $restaurantId,
        int $adjustmentId
    ): StockAdjustment {
        return DB::transaction(function () use (
            $restaurantId,
            $adjustmentId
        ) {

            $adjustment = $this->lockAdjustment(
                $restaurantId,
                $adjustmentId
            );

            $this->ensureDraft($adjustment);

            $warehouse = $this->lockAndValidateWarehouse(
                $restaurantId,
                $adjustment->warehouse_id
            );

            $items = $adjustment->items()
                ->orderBy('inventory_item_id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'An adjustment must contain at least one item.',
                ]);
            }

            foreach ($items as $adjustmentItem) {

                $inventoryItem = InventoryItem::query()
                    ->whereKey($adjustmentItem->inventory_item_id)
                    ->where('restaurant_id', $restaurantId)
                    ->lockForUpdate()
                    ->first();

                if (!$inventoryItem || !$inventoryItem->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'An inventory item is unavailable or inactive.',
                    ]);
                }

                $stock = InventoryStock::query()
                    ->where('warehouse_id', $warehouse->id)
                    ->where('inventory_item_id', $inventoryItem->id)
                    ->lockForUpdate()
                    ->first();

                $currentQuantity = round(
                    (float) ($stock?->quantity ?? 0),
                    4
                );

                $systemQuantity = round(
                    (float) $adjustmentItem->system_quantity,
                    4
                );

                if (abs($currentQuantity - $systemQuantity) >= 0.00005) {
                    throw ValidationException::withMessages([
                        'items' => "Stock for {$inventoryItem->name} changed after this adjustment was created. Please review the adjustment and create a new count.",
                    ]);
                }

                $difference = round(
                    (float) $adjustmentItem->difference_quantity,
                    4
                );

                if ($difference > 0) {

                    $this->transactionService->recordStockIn(
                        $restaurantId,
                        $warehouse->id,
                        $inventoryItem->id,
                        $difference,
                        (float) $adjustmentItem->unit_cost,
                        'stock_adjustment',
                        $adjustment->id,
                        "Stock adjustment {$adjustment->adjustment_number}"
                    );

                } elseif ($difference < 0) {

                    $this->transactionService->recordStockOut(
                        $restaurantId,
                        $warehouse->id,
                        $inventoryItem->id,
                        abs($difference),
                        'stock_adjustment',
                        $adjustment->id,
                        "Stock adjustment {$adjustment->adjustment_number}"
                    );
                }
            }

            $adjustment->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'adjusted_at' => now(),
            ]);

            return $this->adjustmentRepository->findById(
                $restaurantId,
                $adjustment->id
            );
        });
    }

    /**
     * Lock and validate adjustment.
     */
    protected function lockAdjustment(
        int $restaurantId,
        int $adjustmentId
    ): StockAdjustment {
        return StockAdjustment::query()
            ->whereHas('warehouse.branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->whereKey($adjustmentId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Validate warehouse and branch.
     */
    protected function lockAndValidateWarehouse(
        int $restaurantId,
        int $warehouseId
    ): Warehouse {
        $warehouse = Warehouse::query()
            ->with('branch')
            ->whereKey($warehouseId)
            ->lockForUpdate()
            ->first();

        if (
            !$warehouse ||
            $warehouse->status !== 'active' ||
            !$warehouse->branch ||
            $warehouse->branch->status !== 'active' ||
            (int) $warehouse->branch->restaurant_id !== $restaurantId
        ) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'The selected warehouse is unavailable or does not belong to this restaurant.',
            ]);
        }

        return $warehouse;
    }

    /**
     * Ensure adjustment is still a draft.
     */
    protected function ensureDraft(StockAdjustment $adjustment): void
    {
        if ($adjustment->status !== 'draft') {
            throw ValidationException::withMessages([
                'adjustment' => 'Only draft adjustments can be modified or approved.',
            ]);
        }
    }

    /**
     * Prepare adjustment item snapshots.
     */
    protected function prepareItems(
        int $restaurantId,
        int $warehouseId,
        array $items,
        $existingItems = null
    ): array {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'At least one inventory item is required.',
            ]);
        }

        $preparedItems = [];
        $usedInventoryItemIds = [];

        foreach ($items as $row) {

            $inventoryItemId = (int) ($row['inventory_item_id'] ?? 0);

            if (
                $inventoryItemId <= 0 ||
                in_array($inventoryItemId, $usedInventoryItemIds, true)
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Invalid or duplicate inventory item.',
                ]);
            }

            $usedInventoryItemIds[] = $inventoryItemId;

            $inventoryItem = InventoryItem::query()
                ->whereKey($inventoryItemId)
                ->where('restaurant_id', $restaurantId)
                ->where('is_active', true)
                ->first();

            if (!$inventoryItem) {
                throw ValidationException::withMessages([
                    'items' => 'An inventory item is invalid or inactive.',
                ]);
            }

            $countedQuantity = $this->validateQuantity(
                $row['counted_quantity'] ?? null
            );

            if (isset($existingItems[$inventoryItemId])) {

                $existing = $existingItems[$inventoryItemId];

                $systemQuantity = round(
                    (float) $existing->system_quantity,
                    4
                );

                $unitCost = round(
                    (float) $existing->unit_cost,
                    4
                );

            } else {

                $stock = InventoryStock::query()
                    ->where('warehouse_id', $warehouseId)
                    ->where('inventory_item_id', $inventoryItemId)
                    ->lockForUpdate()
                    ->first();

                $systemQuantity = round(
                    (float) ($stock?->quantity ?? 0),
                    4
                );

                $unitCost = round(
                    (float) ($stock?->average_cost ?? 0),
                    4
                );
            }

            $difference = round(
                $countedQuantity - $systemQuantity,
                4
            );

            $preparedItems[] = [
                'inventory_item_id' => $inventoryItemId,
                'system_quantity' => $systemQuantity,
                'counted_quantity' => $countedQuantity,
                'difference_quantity' => $difference,
                'unit_cost' => $unitCost,
                'notes' => $row['notes'] ?? null,
            ];
        }

        return $preparedItems;
    }

    /**
     * Validate and normalize a non-negative quantity.
     */
    protected function validateQuantity(mixed $quantity): float
    {
        if (
            !is_numeric($quantity) ||
            !is_finite((float) $quantity) ||
            (float) $quantity < 0
        ) {
            throw ValidationException::withMessages([
                'items' => 'Counted quantity must be a valid non-negative number.',
            ]);
        }

        return round((float) $quantity, 4);
    }
}
