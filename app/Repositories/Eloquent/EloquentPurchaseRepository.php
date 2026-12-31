<?php

namespace App\Repositories\Eloquent;

use App\Models\Purchase;
use App\Repositories\Contracts\PurchaseRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentPurchaseRepository implements PurchaseRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return Purchase::query()
            ->with([
                'branch',
                'warehouse',
                'supplier',
                'creator',
            ])
            ->where('restaurant_id', $restaurantId)
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery
                        ->where('purchase_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function (Builder $supplierQuery) use ($search) {
                            $supplierQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                isset($filters['branch_id']) && $filters['branch_id'] !== '',
                fn (Builder $query) => $query->where('branch_id', $filters['branch_id'])
            )
            ->when(
                isset($filters['warehouse_id']) && $filters['warehouse_id'] !== '',
                fn (Builder $query) => $query->where('warehouse_id', $filters['warehouse_id'])
            )
            ->when(
                isset($filters['supplier_id']) && $filters['supplier_id'] !== '',
                fn (Builder $query) => $query->where('supplier_id', $filters['supplier_id'])
            )
            ->when(
                isset($filters['status']) && $filters['status'] !== '',
                fn (Builder $query) => $query->where('status', $filters['status'])
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, $date) => $query->whereDate('purchase_date', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, $date) => $query->whereDate('purchase_date', '<=', $date)
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $purchaseId
    ): Purchase {
        return Purchase::query()
            ->with([
                'branch',
                'warehouse',
                'supplier',
                'creator',
                'items.inventoryItem.unit',
                'receipts',
            ])
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($purchaseId);
    }

    public function create(array $data): Purchase
    {
        return Purchase::create($data);
    }

    public function update(Purchase $purchase, array $data): Purchase
    {
        $purchase->update($data);

        return $purchase->fresh([
            'branch',
            'warehouse',
            'supplier',
            'creator',
            'items.inventoryItem.unit',
        ]);
    }

    public function delete(Purchase $purchase): bool
    {
        return (bool) $purchase->delete();
    }

    public function purchaseNumberExists(
        int $restaurantId,
        string $purchaseNumber,
        ?int $exceptId = null
    ): bool {
        return Purchase::withTrashed()
            ->where('restaurant_id', $restaurantId)
            ->where('purchase_number', $purchaseNumber)
            ->when(
                $exceptId,
                fn (Builder $query) => $query->where('id', '!=', $exceptId)
            )
            ->exists();
    }
}