<?php

namespace App\Repositories\Eloquent;

use App\Models\PurchaseReceipt;
use App\Repositories\Contracts\PurchaseReceiptRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentPurchaseReceiptRepository implements PurchaseReceiptRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return PurchaseReceipt::query()
            ->whereHas('purchase', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->with([
                'purchase:id,restaurant_id,purchase_number,branch_id,supplier_id',
                'purchase.branch:id,name',
                'purchase.supplier:id,name',
                'warehouse:id,name,branch_id',
                'receiver:id,name',
            ])
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery->where('receipt_number', 'like', "%{$search}%")
                        ->orWhere('supplier_delivery_note', 'like', "%{$search}%")
                        ->orWhereHas('purchase', function (Builder $purchaseQuery) use ($search) {
                            $purchaseQuery->where('purchase_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['purchase_id'] ?? null, function (Builder $query, $purchaseId) {
                $query->where('purchase_id', $purchaseId);
            })
            ->when($filters['warehouse_id'] ?? null, function (Builder $query, $warehouseId) {
                $query->where('warehouse_id', $warehouseId);
            })
            ->when($filters['status'] ?? null, function (Builder $query, $status) {
                $query->where('status', $status);
            })
            ->when($filters['date_from'] ?? null, function (Builder $query, $date) {
                $query->whereDate('received_date', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function (Builder $query, $date) {
                $query->whereDate('received_date', '<=', $date);
            })
            ->when(
                array_key_exists('branch_ids', $filters),
                function (Builder $query) use ($filters) {
                    $query->whereHas('purchase', function (Builder $purchaseQuery) use ($filters) {
                        $purchaseQuery->whereIn('branch_id', $filters['branch_ids']);
                    });
                }
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $receiptId
    ): PurchaseReceipt {
        return PurchaseReceipt::query()
            ->whereHas('purchase', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->with([
                'purchase.branch',
                'purchase.supplier',
                'purchase.items.inventoryItem.unit',
                'warehouse.branch',
                'receiver',
                'items.purchaseItem',
                'items.inventoryItem.unit',
            ])
            ->findOrFail($receiptId);
    }

    public function create(array $data): PurchaseReceipt
    {
        return PurchaseReceipt::create($data);
    }

    public function update(
        PurchaseReceipt $receipt,
        array $data
    ): PurchaseReceipt {
        $receipt->update($data);

        return $receipt->fresh([
            'purchase',
            'warehouse',
            'receiver',
            'items.purchaseItem',
            'items.inventoryItem.unit',
        ]);
    }

    public function delete(PurchaseReceipt $receipt): bool
    {
        return (bool) $receipt->delete();
    }

    public function receiptNumberExists(
        string $receiptNumber,
        ?int $exceptId = null
    ): bool {
        return PurchaseReceipt::query()
            ->where('receipt_number', $receiptNumber)
            ->when($exceptId, function (Builder $query) use ($exceptId) {
                $query->where('id', '!=', $exceptId);
            })
            ->exists();
    }
}
