<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Warehouse;
use App\Repositories\Contracts\PurchaseReceiptRepositoryInterface;
use App\Services\Contracts\InventoryTransactionServiceInterface;
use App\Services\Contracts\PurchaseReceiptServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReceiptService implements PurchaseReceiptServiceInterface
{
    public function __construct(
        protected PurchaseReceiptRepositoryInterface $receiptRepository,
        protected InventoryTransactionServiceInterface $inventoryTransactionService
    ) {}

    public function getReceipts(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->receiptRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getReceipt(
        int $restaurantId,
        int $receiptId
    ): PurchaseReceipt {
        return $this->receiptRepository->findById(
            $restaurantId,
            $receiptId
        );
    }

    public function createReceipt(
        int $restaurantId,
        array $data
    ): PurchaseReceipt {
        return DB::transaction(function () use ($restaurantId, $data) {
            $purchase = $this->lockPurchase(
                $restaurantId,
                (int) $data['purchase_id']
            );

            $this->ensurePurchaseCanReceive($purchase);

            $this->validateReceiptNumber($data['receipt_number']);

            $warehouse = $this->validateWarehouse(
                $purchase,
                (int) ($data['warehouse_id'] ?? $purchase->warehouse_id)
            );

            $items = $this->prepareReceiptItems(
                $purchase,
                $data['items'] ?? []
            );

            $receipt = $this->receiptRepository->create([
                'purchase_id' => $purchase->id,
                'warehouse_id' => $warehouse->id,
                'receipt_number' => trim($data['receipt_number']),
                'supplier_delivery_note' => $data['supplier_delivery_note'] ?? null,
                'received_date' => $data['received_date'],
                'status' => 'draft',
                'received_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $receipt->items()->create($item);
            }

            return $this->receiptRepository->findById(
                $restaurantId,
                $receipt->id
            );
        });
    }

    public function updateReceipt(
        int $restaurantId,
        int $receiptId,
        array $data
    ): PurchaseReceipt {
        return DB::transaction(function () use (
            $restaurantId,
            $receiptId,
            $data
        ) {
            $receipt = $this->lockReceipt($restaurantId, $receiptId);

            $this->ensureDraftReceipt($receipt);

            $purchase = $this->lockPurchase(
                $restaurantId,
                $receipt->purchase_id
            );

            $this->ensurePurchaseCanReceive($purchase);

            $this->validateReceiptNumber(
                $data['receipt_number'],
                $receipt->id
            );

            $warehouse = $this->validateWarehouse(
                $purchase,
                (int) ($data['warehouse_id'] ?? $receipt->warehouse_id)
            );

            $items = $this->prepareReceiptItems(
                $purchase,
                $data['items'] ?? []
            );

            $this->receiptRepository->update($receipt, [
                'warehouse_id' => $warehouse->id,
                'receipt_number' => trim($data['receipt_number']),
                'supplier_delivery_note' => $data['supplier_delivery_note'] ?? null,
                'received_date' => $data['received_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            $receipt->items()->delete();

            foreach ($items as $item) {
                $receipt->items()->create($item);
            }

            return $this->receiptRepository->findById(
                $restaurantId,
                $receipt->id
            );
        });
    }

    public function deleteReceipt(
        int $restaurantId,
        int $receiptId
    ): bool {
        return DB::transaction(function () use ($restaurantId, $receiptId) {
            $receipt = $this->lockReceipt($restaurantId, $receiptId);

            $this->ensureDraftReceipt($receipt);

            return $this->receiptRepository->delete($receipt);
        });
    }

    public function completeReceipt(
        int $restaurantId,
        int $receiptId
    ): PurchaseReceipt {
        return DB::transaction(function () use ($restaurantId, $receiptId) {
            $receipt = $this->lockReceipt($restaurantId, $receiptId);

            $this->ensureDraftReceipt($receipt);

            $purchase = $this->lockPurchase(
                $restaurantId,
                $receipt->purchase_id
            );

            $this->ensurePurchaseCanReceive($purchase);

            $warehouse = $this->validateWarehouse(
                $purchase,
                $receipt->warehouse_id
            );

            $receiptItems = PurchaseReceiptItem::query()
                ->where('purchase_receipt_id', $receipt->id)
                ->lockForUpdate()
                ->get();

            if ($receiptItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'A receipt must contain at least one item.',
                ]);
            }

            $purchaseItems = PurchaseItem::query()
                ->where('purchase_id', $purchase->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($receiptItems as $receiptItem) {
                $purchaseItem = $purchaseItems->get(
                    $receiptItem->purchase_item_id
                );

                if (!$purchaseItem) {
                    throw ValidationException::withMessages([
                        'items' => 'A receipt item does not belong to this purchase.',
                    ]);
                }

                if (
                    (int) $receiptItem->inventory_item_id !==
                    (int) $purchaseItem->inventory_item_id
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'The inventory item does not match the purchase item.',
                    ]);
                }

                $received = (float) $receiptItem->received_quantity;
                $accepted = (float) $receiptItem->accepted_quantity;
                $rejected = (float) $receiptItem->rejected_quantity;

                $remaining = round(
                    (float) $purchaseItem->ordered_quantity -
                    (float) $purchaseItem->received_quantity,
                    4
                );

                if ($received > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => "Received quantity exceeds the remaining ordered quantity for {$purchaseItem->item_name}.",
                    ]);
                }

                if (round($accepted + $rejected, 4) !== round($received, 4)) {
                    throw ValidationException::withMessages([
                        'items' => 'Accepted quantity plus rejected quantity must equal received quantity.',
                    ]);
                }

                if ($accepted > 0) {
                    $this->inventoryTransactionService->recordStockIn(
                        $restaurantId,
                        $warehouse->id,
                        $receiptItem->inventory_item_id,
                        $accepted,
                        (float) $receiptItem->unit_cost,
                        'purchase_receipt',
                        $receipt->id,
                        'Accepted goods from purchase receipt ' . $receipt->receipt_number
                    );
                }

                $purchaseItem->received_quantity = round(
                    (float) $purchaseItem->received_quantity + $received,
                    4
                );

                $purchaseItem->save();
            }

            $receipt->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $allItemsReceived = $purchaseItems->every(
                fn (PurchaseItem $item) =>
                    (float) $item->received_quantity >=
                    (float) $item->ordered_quantity
            );

            $purchase->update([
                'status' => $allItemsReceived
                    ? 'received'
                    : 'partially_received',
            ]);

            return $this->receiptRepository->findById(
                $restaurantId,
                $receipt->id
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Private Helpers
    |--------------------------------------------------------------------------
    */

    private function lockPurchase(
        int $restaurantId,
        int $purchaseId
    ): Purchase {
        return Purchase::query()
            ->where('restaurant_id', $restaurantId)
            ->whereKey($purchaseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockReceipt(
        int $restaurantId,
        int $receiptId
    ): PurchaseReceipt {
        return PurchaseReceipt::query()
            ->whereKey($receiptId)
            ->whereHas('purchase', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensurePurchaseCanReceive(Purchase $purchase): void
    {
        if (!in_array($purchase->status, [
            'approved',
            'partially_received',
        ], true)) {
            throw ValidationException::withMessages([
                'purchase_id' => 'Only approved or partially received purchases can receive goods.',
            ]);
        }
    }

    private function ensureDraftReceipt(PurchaseReceipt $receipt): void
    {
        if ($receipt->status !== 'draft') {
            throw ValidationException::withMessages([
                'receipt' => 'Only draft receipts can be modified, deleted, or completed.',
            ]);
        }
    }

    private function validateReceiptNumber(
        string $receiptNumber,
        ?int $exceptId = null
    ): void {
        if ($this->receiptRepository->receiptNumberExists(
            trim($receiptNumber),
            $exceptId
        )) {
            throw ValidationException::withMessages([
                'receipt_number' => 'This receipt number has already been used.',
            ]);
        }
    }

    private function validateWarehouse(
        Purchase $purchase,
        int $warehouseId
    ): Warehouse {
        $warehouse = Warehouse::query()
            ->whereKey($warehouseId)
            ->where('branch_id', $purchase->branch_id)
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($purchase) {
                $query->where('restaurant_id', $purchase->restaurant_id)
                    ->where('status', 'active');
            })
            ->first();

        if (!$warehouse) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'The selected warehouse must be active and belong to the purchase branch.',
            ]);
        }

        return $warehouse;
    }

    private function prepareReceiptItems(
        Purchase $purchase,
        array $items
    ): array {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'A receipt must contain at least one item.',
            ]);
        }

        $purchaseItems = PurchaseItem::query()
            ->where('purchase_id', $purchase->id)
            ->whereIn('id', collect($items)->pluck('purchase_item_id'))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $prepared = [];
        $seen = [];

        foreach ($items as $index => $item) {
            $purchaseItemId = (int) ($item['purchase_item_id'] ?? 0);

            if (isset($seen[$purchaseItemId])) {
                throw ValidationException::withMessages([
                    "items.{$index}.purchase_item_id" => 'Duplicate purchase items are not allowed.',
                ]);
            }

            $seen[$purchaseItemId] = true;

            $purchaseItem = $purchaseItems->get($purchaseItemId);

            if (!$purchaseItem) {
                throw ValidationException::withMessages([
                    "items.{$index}.purchase_item_id" => 'The selected item does not belong to this purchase.',
                ]);
            }

            $received = $this->positiveOrZero(
                $item['received_quantity'] ?? null,
                "items.{$index}.received_quantity"
            );

            $accepted = $this->positiveOrZero(
                $item['accepted_quantity'] ?? null,
                "items.{$index}.accepted_quantity"
            );

            $rejected = $this->positiveOrZero(
                $item['rejected_quantity'] ?? null,
                "items.{$index}.rejected_quantity"
            );

            $unitCost = $this->positiveOrZero(
                $item['unit_cost'] ?? $purchaseItem->unit_cost,
                "items.{$index}.unit_cost"
            );

            if ($received <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.received_quantity" => 'Received quantity must be greater than zero.',
                ]);
            }

            if (round($accepted + $rejected, 4) !== round($received, 4)) {
                throw ValidationException::withMessages([
                    "items.{$index}.received_quantity" => 'Accepted quantity plus rejected quantity must equal received quantity.',
                ]);
            }

            $remaining = round(
                (float) $purchaseItem->ordered_quantity -
                (float) $purchaseItem->received_quantity,
                4
            );

            if ($received > $remaining) {
                throw ValidationException::withMessages([
                    "items.{$index}.received_quantity" => 'Received quantity exceeds the remaining ordered quantity.',
                ]);
            }

            $prepared[] = [
                'purchase_item_id' => $purchaseItem->id,
                'inventory_item_id' => $purchaseItem->inventory_item_id,
                'received_quantity' => $received,
                'accepted_quantity' => $accepted,
                'rejected_quantity' => $rejected,
                'unit_cost' => $unitCost,
                'rejection_reason' => $item['rejection_reason'] ?? null,
                'notes' => $item['notes'] ?? null,
            ];
        }

        return $prepared;
    }

    private function positiveOrZero(
        mixed $value,
        string $field
    ): float {
        if (
            !is_numeric($value) ||
            !is_finite((float) $value) ||
            (float) $value < 0
        ) {
            throw ValidationException::withMessages([
                $field => 'The value must be a valid non-negative number.',
            ]);
        }

        return round((float) $value, 4);
    }
}
