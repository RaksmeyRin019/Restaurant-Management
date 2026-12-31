<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use App\Repositories\Contracts\StockTransferRepositoryInterface;
use App\Services\Contracts\InventoryTransactionServiceInterface;
use App\Services\Contracts\StockTransferServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferService implements StockTransferServiceInterface
{
    public function __construct(
        protected StockTransferRepositoryInterface $transferRepository,
        protected InventoryTransactionServiceInterface $inventoryTransactionService
    ) {}

    public function getTransfers(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->transferRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getTransfer(
        int $restaurantId,
        int $transferId
    ): StockTransfer {
        return $this->transferRepository->findById(
            $restaurantId,
            $transferId
        );
    }

    public function createTransfer(
        int $restaurantId,
        array $data
    ): StockTransfer {
        $transferId = DB::transaction(function () use ($restaurantId, $data) {
            $fromWarehouse = $this->validateWarehouses(
                $restaurantId,
                (int) $data['from_warehouse_id'],
                (int) $data['to_warehouse_id']
            );

            $this->validateTransferNumber(
                $data['transfer_number']
            );

            $items = $this->prepareItems(
                $restaurantId,
                $fromWarehouse->id,
                $data['items'] ?? []
            );

            $transfer = $this->transferRepository->create([
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => (int) $data['to_warehouse_id'],
                'transfer_number' => $data['transfer_number'],
                'notes' => $data['notes'] ?? null,
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);

            foreach ($items as $item) {
                $transfer->items()->create($item);
            }

            return $transfer->id;
        });

        return $this->getTransfer($restaurantId, $transferId);
    }

    public function updateTransfer(
        int $restaurantId,
        int $transferId,
        array $data
    ): StockTransfer {
        DB::transaction(function () use ($restaurantId, $transferId, $data) {
            $transfer = $this->lockTransfer(
                $restaurantId,
                $transferId
            );

            if ($transfer->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft transfers can be updated.',
                ]);
            }

            $fromWarehouse = $this->validateWarehouses(
                $restaurantId,
                (int) $data['from_warehouse_id'],
                (int) $data['to_warehouse_id']
            );

            $this->validateTransferNumber(
                $data['transfer_number'],
                $transfer->id
            );

            $items = $this->prepareItems(
                $restaurantId,
                $fromWarehouse->id,
                $data['items'] ?? []
            );

            $this->transferRepository->update($transfer, [
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => (int) $data['to_warehouse_id'],
                'transfer_number' => $data['transfer_number'],
                'notes' => $data['notes'] ?? null,
            ]);

            $transfer->items()->delete();

            foreach ($items as $item) {
                $transfer->items()->create($item);
            }
        });

        return $this->getTransfer($restaurantId, $transferId);
    }

    public function deleteTransfer(
        int $restaurantId,
        int $transferId
    ): bool {
        return DB::transaction(function () use ($restaurantId, $transferId) {
            $transfer = $this->lockTransfer(
                $restaurantId,
                $transferId
            );

            if ($transfer->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft transfers can be deleted.',
                ]);
            }

            return $this->transferRepository->delete($transfer);
        });
    }

    /**
     * Dispatch selected quantities from the source warehouse.
     *
     * Expected:
     * [
     *     [
     *         'transfer_item_id' => 1,
     *         'shipped_quantity' => 10,
     *     ],
     * ]
     */
    public function dispatchTransfer(
        int $restaurantId,
        int $transferId,
        array $shippedItems
    ): StockTransfer {
        DB::transaction(function () use (
            $restaurantId,
            $transferId,
            $shippedItems
        ) {
            $transfer = $this->lockTransfer(
                $restaurantId,
                $transferId
            );

            if (!in_array($transfer->status, [
                'draft',
                'partially_shipped',
                'in_transit',
                'partially_received',
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This transfer cannot be dispatched.',
                ]);
            }

            $items = StockTransferItem::query()
                ->where('stock_transfer_id', $transfer->id)
                ->orderBy('inventory_item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'This transfer has no items.',
                ]);
            }

            $dispatchRows = $this->normalizeMovementRows(
                $shippedItems,
                'shipped_quantity'
            );

            foreach ($dispatchRows as $row) {
                $item = $items->get($row['transfer_item_id']);

                if (!$item) {
                    throw ValidationException::withMessages([
                        'items' => 'An invalid transfer item was provided.',
                    ]);
                }

                $quantityUnits = $this->quantityUnits(
                    $row['quantity']
                );

                $remainingUnits = $this->quantityUnits(
                    $item->requested_quantity
                ) - $this->quantityUnits(
                    $item->shipped_quantity
                );

                if ($quantityUnits > $remainingUnits) {
                    throw ValidationException::withMessages([
                        'items' => "Dispatch quantity exceeds the remaining requested quantity for {$item->inventoryItem->name}.",
                    ]);
                }

                $this->inventoryTransactionService->recordStockOut(
                    $restaurantId,
                    $transfer->from_warehouse_id,
                    $item->inventory_item_id,
                    $row['quantity'],
                    'stock_transfer',
                    $transfer->id,
                    "Stock transfer {$transfer->transfer_number} dispatched."
                );

                $newShippedUnits = $this->quantityUnits(
                    $item->shipped_quantity
                ) + $quantityUnits;

                $item->update([
                    'shipped_quantity' => $this->unitsQuantity(
                        $newShippedUnits
                    ),
                ]);
            }

            $transfer->load('items');

            $allRequestedShipped = $this->allRequestedShipped(
                $transfer->items
            );

            $hasReceived = $transfer->items->contains(
                fn ($item) => $this->quantityUnits(
                    $item->received_quantity
                ) > 0
            );

            $transfer->update([
                'status' => $hasReceived
                    ? 'partially_received'
                    : ($allRequestedShipped
                        ? 'in_transit'
                        : 'partially_shipped'),

                'shipped_by' => Auth::id(),
                'shipped_at' => $transfer->shipped_at ?? now(),
            ]);
        });

        return $this->getTransfer($restaurantId, $transferId);
    }

    /**
     * Receive selected quantities at the destination warehouse.
     *
     * Expected:
     * [
     *     [
     *         'transfer_item_id' => 1,
     *         'received_quantity' => 10,
     *     ],
     * ]
     */
    public function receiveTransfer(
        int $restaurantId,
        int $transferId,
        array $receivedItems
    ): StockTransfer {
        DB::transaction(function () use (
            $restaurantId,
            $transferId,
            $receivedItems
        ) {
            $transfer = $this->lockTransfer(
                $restaurantId,
                $transferId
            );

            if (!in_array($transfer->status, [
                'in_transit',
                'partially_shipped',
                'partially_received',
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This transfer cannot be received.',
                ]);
            }

            $items = StockTransferItem::query()
                ->where('stock_transfer_id', $transfer->id)
                ->orderBy('inventory_item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $receiveRows = $this->normalizeMovementRows(
                $receivedItems,
                'received_quantity'
            );

            foreach ($receiveRows as $row) {
                $item = $items->get($row['transfer_item_id']);

                if (!$item) {
                    throw ValidationException::withMessages([
                        'items' => 'An invalid transfer item was provided.',
                    ]);
                }

                $quantityUnits = $this->quantityUnits(
                    $row['quantity']
                );

                $remainingUnits = $this->quantityUnits(
                    $item->shipped_quantity
                ) - $this->quantityUnits(
                    $item->received_quantity
                );

                if ($quantityUnits > $remainingUnits) {
                    throw ValidationException::withMessages([
                        'items' => "Receiving quantity exceeds the outstanding shipped quantity for {$item->inventoryItem->name}.",
                    ]);
                }

                $this->inventoryTransactionService->recordStockIn(
                    $restaurantId,
                    $transfer->to_warehouse_id,
                    $item->inventory_item_id,
                    $row['quantity'],
                    (float) $item->unit_cost,
                    'stock_transfer',
                    $transfer->id,
                    "Stock transfer {$transfer->transfer_number} received."
                );

                $newReceivedUnits = $this->quantityUnits(
                    $item->received_quantity
                ) + $quantityUnits;

                $item->update([
                    'received_quantity' => $this->unitsQuantity(
                        $newReceivedUnits
                    ),
                ]);
            }

            $transfer->load('items');

            $allRequestedShipped = $this->allRequestedShipped(
                $transfer->items
            );

            $allShippedReceived = $this->allShippedReceived(
                $transfer->items
            );

            $hasReceived = $transfer->items->contains(
                fn ($item) => $this->quantityUnits(
                    $item->received_quantity
                ) > 0
            );

            $completed = $allRequestedShipped && $allShippedReceived;

            $transfer->update([
                'status' => $completed
                    ? 'completed'
                    : ($hasReceived
                        ? 'partially_received'
                        : ($allRequestedShipped
                            ? 'in_transit'
                            : 'partially_shipped')),

                'received_by' => Auth::id(),
                'completed_at' => $completed
                    ? now()
                    : null,
            ]);
        });

        return $this->getTransfer($restaurantId, $transferId);
    }

    /**
     * Lock and scope the transfer to the current restaurant.
     */
    protected function lockTransfer(
        int $restaurantId,
        int $transferId
    ): StockTransfer {
        return StockTransfer::query()
            ->whereKey($transferId)
            ->whereHas('fromWarehouse.branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->whereHas('toWarehouse.branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Validate both warehouses and their branches.
     */
    protected function validateWarehouses(
        int $restaurantId,
        int $fromWarehouseId,
        int $toWarehouseId
    ): Warehouse {
        if ($fromWarehouseId === $toWarehouseId) {
            throw ValidationException::withMessages([
                'to_warehouse_id' => 'Source and destination warehouses must be different.',
            ]);
        }

        $fromWarehouse = Warehouse::query()
            ->with('branch')
            ->whereKey($fromWarehouseId)
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->first();

        if (!$fromWarehouse) {
            throw ValidationException::withMessages([
                'from_warehouse_id' => 'The source warehouse is unavailable or inactive.',
            ]);
        }

        $toWarehouse = Warehouse::query()
            ->whereKey($toWarehouseId)
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->first();

        if (!$toWarehouse) {
            throw ValidationException::withMessages([
                'to_warehouse_id' => 'The destination warehouse is unavailable or inactive.',
            ]);
        }

        return $fromWarehouse;
    }

    /**
     * Validate item ownership and prepare draft item snapshots.
     */
    protected function prepareItems(
        int $restaurantId,
        int $fromWarehouseId,
        array $items
    ): array {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'At least one inventory item is required.',
            ]);
        }

        $prepared = [];
        $seen = [];

        foreach ($items as $index => $row) {
            $inventoryItemId = (int) ($row['inventory_item_id'] ?? 0);

            if (!$inventoryItemId || isset($seen[$inventoryItemId])) {
                throw ValidationException::withMessages([
                    "items.{$index}.inventory_item_id" =>
                        'Select a valid inventory item. Duplicate items are not allowed.',
                ]);
            }

            $seen[$inventoryItemId] = true;

            $quantity = $row['requested_quantity'] ?? null;

            $this->validatePositiveQuantity(
                $quantity,
                "items.{$index}.requested_quantity"
            );

            $inventoryItem = InventoryItem::query()
                ->whereKey($inventoryItemId)
                ->where('restaurant_id', $restaurantId)
                ->where('is_active', true)
                ->first();

            if (!$inventoryItem) {
                throw ValidationException::withMessages([
                    "items.{$index}.inventory_item_id" =>
                        'The selected inventory item is unavailable or inactive.',
                ]);
            }

            $stock = InventoryStock::query()
                ->where('warehouse_id', $fromWarehouseId)
                ->where('inventory_item_id', $inventoryItemId)
                ->first();

            $prepared[] = [
                'inventory_item_id' => $inventoryItemId,
                'requested_quantity' => $this->unitsQuantity(
                    $this->quantityUnits($quantity)
                ),
                'shipped_quantity' => 0,
                'received_quantity' => 0,
                'unit_cost' => $stock
                    ? (float) $stock->average_cost
                    : 0,
                'notes' => $row['notes'] ?? null,
            ];
        }

        return $prepared;
    }

    protected function validateTransferNumber(
        string $transferNumber,
        ?int $exceptId = null
    ): void {
        if ($this->transferRepository->transferNumberExists(
            $transferNumber,
            $exceptId
        )) {
            throw ValidationException::withMessages([
                'transfer_number' => 'This transfer number has already been used.',
            ]);
        }
    }

    /**
     * Normalize movement rows and reject duplicate transfer item IDs.
     */
    protected function normalizeMovementRows(
        array $rows,
        string $quantityField
    ): array {
        if (empty($rows)) {
            throw ValidationException::withMessages([
                'items' => 'At least one transfer item is required.',
            ]);
        }

        $normalized = [];
        $seen = [];

        foreach ($rows as $index => $row) {
            $itemId = (int) ($row['transfer_item_id'] ?? 0);

            if (!$itemId || isset($seen[$itemId])) {
                throw ValidationException::withMessages([
                    "items.{$index}.transfer_item_id" =>
                        'Select a valid transfer item. Duplicate entries are not allowed.',
                ]);
            }

            $seen[$itemId] = true;

            $quantity = $row[$quantityField] ?? null;

            $this->validatePositiveQuantity(
                $quantity,
                "items.{$index}.{$quantityField}"
            );

            $normalized[] = [
                'transfer_item_id' => $itemId,
                'quantity' => $this->unitsQuantity(
                    $this->quantityUnits($quantity)
                ),
            ];
        }

        return $normalized;
    }

    protected function validatePositiveQuantity(
        mixed $quantity,
        string $field
    ): void {
        if (
            !is_numeric($quantity) ||
            !is_finite((float) $quantity) ||
            (float) $quantity <= 0
        ) {
            throw ValidationException::withMessages([
                $field => 'Quantity must be a finite number greater than zero.',
            ]);
        }
    }

    /**
     * Convert decimal quantities to integer units of 0.0001.
     */
    protected function quantityUnits(mixed $quantity): int
    {
        return (int) round((float) $quantity * 10000);
    }

    protected function unitsQuantity(int $units): float
    {
        return round($units / 10000, 4);
    }

    protected function allRequestedShipped($items): bool
    {
        return $items->every(function ($item) {
            return $this->quantityUnits($item->shipped_quantity)
                >= $this->quantityUnits($item->requested_quantity);
        });
    }

    protected function allShippedReceived($items): bool
    {
        return $items->every(function ($item) {
            return $this->quantityUnits($item->received_quantity)
                >= $this->quantityUnits($item->shipped_quantity);
        });
    }
}
