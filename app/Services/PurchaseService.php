<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Repositories\Contracts\PurchaseRepositoryInterface;
use App\Services\Contracts\PurchaseServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService implements PurchaseServiceInterface
{
    public function __construct(
        private readonly PurchaseRepositoryInterface $purchaseRepository
    ) {}

    public function getPurchases(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->purchaseRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getPurchase(
        int $restaurantId,
        int $purchaseId
    ): Purchase {
        return $this->purchaseRepository->findById(
            $restaurantId,
            $purchaseId
        );
    }

    public function createPurchase(
        int $restaurantId,
        array $data
    ): Purchase {
        return DB::transaction(function () use ($restaurantId, $data) {
            $this->validatePurchaseResources($restaurantId, $data);

            $purchaseNumber = trim($data['purchase_number'] ?? '');

            if ($purchaseNumber === '') {
                $this->fail('purchase_number', 'Purchase number is required.');
            }

            if ($this->purchaseRepository->purchaseNumberExists(
                $restaurantId,
                $purchaseNumber
            )) {
                $this->fail('purchase_number', 'This purchase number already exists.');
            }

            $items = $data['items'] ?? [];

            $totals = $this->calculateTotals($restaurantId, $items, $data);

            $purchaseData = [
                'restaurant_id' => $restaurantId,
                'branch_id' => $data['branch_id'],
                'warehouse_id' => $data['warehouse_id'],
                'supplier_id' => $data['supplier_id'],
                'purchase_number' => $purchaseNumber,
                'purchase_date' => $data['purchase_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'currency' => $data['currency'] ?? 'USD',
                'exchange_rate' => $data['exchange_rate'] ?? 1,
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'tax_amount' => $totals['tax_amount'],
                'shipping_amount' => $totals['shipping_amount'],
                'grand_total' => $totals['grand_total'],
                'status' => 'draft',
                'created_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ];

            $purchase = $this->purchaseRepository->create($purchaseData);

            $this->createPurchaseItems($purchase, $totals['items']);

            return $this->purchaseRepository->findById(
                $restaurantId,
                $purchase->id
            );
        });
    }

    public function updatePurchase(
        int $restaurantId,
        int $purchaseId,
        array $data
    ): Purchase {
        return DB::transaction(function () use ($restaurantId, $purchaseId, $data) {
            $purchase = Purchase::query()
                ->where('restaurant_id', $restaurantId)
                ->whereKey($purchaseId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($purchase->status !== 'draft') {
                $this->fail(
                    'purchase',
                    'Only draft purchases can be updated.'
                );
            }

            if ($purchase->receipts()->exists()) {
                $this->fail(
                    'purchase',
                    'A purchase with receiving history cannot be updated.'
                );
            }

            if ($purchase->items()->where('received_quantity', '>', 0)->exists()) {
                $this->fail(
                    'purchase',
                    'A purchase with received quantities cannot be updated.'
                );
            }

            $this->validatePurchaseResources($restaurantId, $data);

            $purchaseNumber = trim(
                $data['purchase_number'] ?? $purchase->purchase_number
            );

            if ($this->purchaseRepository->purchaseNumberExists(
                $restaurantId,
                $purchaseNumber,
                $purchase->id
            )) {
                $this->fail(
                    'purchase_number',
                    'This purchase number already exists.'
                );
            }

            $items = $data['items'] ?? [];

            $totals = $this->calculateTotals($restaurantId, $items, $data);

            $purchaseData = [
                'branch_id' => $data['branch_id'],
                'warehouse_id' => $data['warehouse_id'],
                'supplier_id' => $data['supplier_id'],
                'purchase_number' => $purchaseNumber,
                'purchase_date' => $data['purchase_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'currency' => $data['currency'] ?? $purchase->currency,
                'exchange_rate' => $data['exchange_rate'] ?? $purchase->exchange_rate,
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'tax_amount' => $totals['tax_amount'],
                'shipping_amount' => $totals['shipping_amount'],
                'grand_total' => $totals['grand_total'],
                'notes' => $data['notes'] ?? null,
            ];

            $this->purchaseRepository->update($purchase, $purchaseData);

            $purchase->items()->delete();

            $this->createPurchaseItems($purchase, $totals['items']);

            return $this->purchaseRepository->findById(
                $restaurantId,
                $purchase->id
            );
        });
    }


    public function submitPurchase(
        int $restaurantId,
        int $purchaseId
    ): Purchase {
        return DB::transaction(function () use ($restaurantId, $purchaseId) {
            $purchase = $this->lockPurchase($restaurantId, $purchaseId);

            if ($purchase->status !== 'draft') {
                $this->fail(
                    'purchase',
                    'Only draft purchases can be submitted.'
                );
            }

            if (!$purchase->items()->exists()) {
                $this->fail(
                    'purchase',
                    'A purchase must contain at least one item before submission.'
                );
            }

            $purchase->status = 'submitted';
            $purchase->save();

            return $this->purchaseRepository->findById(
                $restaurantId,
                $purchase->id
            );
        });
    }

    public function approvePurchase(
        int $restaurantId,
        int $purchaseId
    ): Purchase {
        return DB::transaction(function () use ($restaurantId, $purchaseId) {
            $purchase = $this->lockPurchase($restaurantId, $purchaseId);

            if ($purchase->status !== 'submitted') {
                $this->fail(
                    'purchase',
                    'Only submitted purchases can be approved.'
                );
            }

            if (!$purchase->items()->exists()) {
                $this->fail(
                    'purchase',
                    'A purchase without items cannot be approved.'
                );
            }

            $purchase->status = 'approved';
            $purchase->save();

            return $this->purchaseRepository->findById(
                $restaurantId,
                $purchase->id
            );
        });
    }

    public function returnPurchaseForRevision(
        int $restaurantId,
        int $purchaseId
    ): Purchase {
        return DB::transaction(function () use ($restaurantId, $purchaseId) {
            $purchase = $this->lockPurchase($restaurantId, $purchaseId);

            if ($purchase->status !== 'submitted') {
                $this->fail(
                    'purchase',
                    'Only submitted purchases can be returned for revision.'
                );
            }

            $purchase->status = 'draft';
            $purchase->save();

            return $this->purchaseRepository->findById(
                $restaurantId,
                $purchase->id
            );
        });
    }

    public function cancelPurchase(
        int $restaurantId,
        int $purchaseId
    ): Purchase {
        return DB::transaction(function () use ($restaurantId, $purchaseId) {
            $purchase = $this->lockPurchase($restaurantId, $purchaseId);

            if (!in_array(
                $purchase->status,
                ['draft', 'submitted', 'approved'],
                true
            )) {
                $this->fail(
                    'purchase',
                    'This purchase cannot be cancelled in its current status.'
                );
            }

            if ($purchase->receipts()->exists()) {
                $this->fail(
                    'purchase',
                    'A purchase with receiving history cannot be cancelled.'
                );
            }

            if ($purchase->items()->where('received_quantity', '>', 0)->exists()) {
                $this->fail(
                    'purchase',
                    'A purchase with received quantities cannot be cancelled.'
                );
            }

            $purchase->status = 'cancelled';
            $purchase->save();

            return $this->purchaseRepository->findById(
                $restaurantId,
                $purchase->id
            );
        });
    }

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


    public function deletePurchase(
        int $restaurantId,
        int $purchaseId
    ): bool {
        return DB::transaction(function () use ($restaurantId, $purchaseId) {
            $purchase = Purchase::query()
                ->where('restaurant_id', $restaurantId)
                ->whereKey($purchaseId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($purchase->status !== 'draft') {
                $this->fail(
                    'purchase',
                    'Only draft purchases can be deleted.'
                );
            }

            if ($purchase->receipts()->exists()) {
                $this->fail(
                    'purchase',
                    'This purchase cannot be deleted because receiving history exists.'
                );
            }

            if ($purchase->items()->where('received_quantity', '>', 0)->exists()) {
                $this->fail(
                    'purchase',
                    'This purchase cannot be deleted because items have been received.'
                );
            }

            return $this->purchaseRepository->delete($purchase);
        });
    }

    private function validatePurchaseResources(
        int $restaurantId,
        array $data
    ): void {
        $branch = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->find($data['branch_id'] ?? null);

        if (!$branch) {
            $this->fail('branch_id', 'Please select an active branch.');
        }

        $warehouse = Warehouse::query()
            ->where('branch_id', $branch->id)
            ->where('status', 'active')
            ->find($data['warehouse_id'] ?? null);

        if (!$warehouse) {
            $this->fail(
                'warehouse_id',
                'The selected warehouse must belong to the selected active branch.'
            );
        }

        $supplier = Supplier::query()
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->find($data['supplier_id'] ?? null);

        if (!$supplier) {
            $this->fail('supplier_id', 'Please select an active supplier.');
        }

        $currency = $data['currency'] ?? 'USD';

        if (!in_array($currency, ['USD', 'KHR'], true)) {
            $this->fail('currency', 'Only USD and KHR currencies are supported.');
        }

        $exchangeRate = $this->positiveNumber(
            $data['exchange_rate'] ?? 1,
            'exchange_rate',
            'Exchange rate must be greater than zero.'
        );

        if ($exchangeRate <= 0) {
            $this->fail('exchange_rate', 'Exchange rate must be greater than zero.');
        }
    }

    private function calculateTotals(
        int $restaurantId,
        array $items,
        array $data
    ): array {
        if (empty($items)) {
            $this->fail('items', 'A purchase must contain at least one item.');
        }

        $subtotal = 0;
        $itemDiscountTotal = 0;
        $itemTaxTotal = 0;
        $preparedItems = [];
        $usedInventoryItemIds = [];

        foreach ($items as $index => $item) {
            $field = "items.{$index}";

            $inventoryItemId = (int) ($item['inventory_item_id'] ?? 0);

            if (in_array($inventoryItemId, $usedInventoryItemIds, true)) {
                $this->fail(
                    "{$field}.inventory_item_id",
                    'An inventory item cannot appear more than once in a purchase.'
                );
            }

            $usedInventoryItemIds[] = $inventoryItemId;

            $inventoryItem = InventoryItem::query()
                ->with([
                    'ingredient',
                    'productVariation.product',
                    'unit',
                ])
                ->where('restaurant_id', $restaurantId)
                ->where('is_active', true)
                ->find($inventoryItemId);

            if (!$inventoryItem) {
                $this->fail(
                    "{$field}.inventory_item_id",
                    'The selected inventory item is invalid or inactive.'
                );
            }

            $quantity = $this->positiveNumber(
                $item['ordered_quantity'] ?? 0,
                "{$field}.ordered_quantity",
                'Ordered quantity must be greater than zero.'
            );

            $unitCost = $this->nonNegativeNumber(
                $item['unit_cost'] ?? 0,
                "{$field}.unit_cost",
                'Unit cost cannot be negative.'
            );

            $discount = $this->nonNegativeNumber(
                $item['discount_amount'] ?? 0,
                "{$field}.discount_amount",
                'Discount cannot be negative.'
            );

            $tax = $this->nonNegativeNumber(
                $item['tax_amount'] ?? 0,
                "{$field}.tax_amount",
                'Tax cannot be negative.'
            );

            $gross = round($quantity * $unitCost, 4);

            if ($discount > $gross) {
                $this->fail(
                    "{$field}.discount_amount",
                    'Item discount cannot exceed its gross amount.'
                );
            }

            $lineTotal = round($gross - $discount + $tax, 4);

            $subtotal += $gross;
            $itemDiscountTotal += $discount;
            $itemTaxTotal += $tax;

            $preparedItems[] = [
                'inventory_item_id' => $inventoryItem->id,
                'item_name' => $inventoryItem->name,
                'item_sku' => $inventoryItem->sku,
                'ordered_quantity' => $quantity,
                'received_quantity' => 0,
                'unit_cost' => $unitCost,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'line_total' => $lineTotal,
                'notes' => $item['notes'] ?? null,
            ];
        }

        $headerDiscount = $this->nonNegativeNumber(
            $data['discount_amount'] ?? 0,
            'discount_amount',
            'Purchase discount cannot be negative.'
        );

        $headerTax = $this->nonNegativeNumber(
            $data['tax_amount'] ?? 0,
            'tax_amount',
            'Purchase tax cannot be negative.'
        );

        $shipping = $this->nonNegativeNumber(
            $data['shipping_amount'] ?? 0,
            'shipping_amount',
            'Shipping amount cannot be negative.'
        );

        $totalDiscount = round($itemDiscountTotal + $headerDiscount, 4);
        $totalTax = round($itemTaxTotal + $headerTax, 4);

        if ($totalDiscount > $subtotal) {
            $this->fail(
                'discount_amount',
                'Total discount cannot exceed the purchase subtotal.'
            );
        }

        $grandTotal = round(
            $subtotal - $totalDiscount + $totalTax + $shipping,
            4
        );

        return [
            'items' => $preparedItems,
            'subtotal' => round($subtotal, 4),
            'discount_amount' => $totalDiscount,
            'tax_amount' => $totalTax,
            'shipping_amount' => round($shipping, 4),
            'grand_total' => $grandTotal,
        ];
    }

    private function createPurchaseItems(
        Purchase $purchase,
        array $items
    ): void {
        foreach ($items as $item) {
            $purchase->items()->create($item);
        }
    }

    private function positiveNumber(
        mixed $value,
        string $field,
        string $message
    ): float {
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value <= 0) {
            $this->fail($field, $message);
        }

        return round((float) $value, 4);
    }

    private function nonNegativeNumber(
        mixed $value,
        string $field,
        string $message
    ): float {
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0) {
            $this->fail($field, $message);
        }

        return round((float) $value, 4);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}