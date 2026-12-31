<?php

namespace App\Repositories\Eloquent;

use App\Models\StockAdjustment;
use App\Repositories\Contracts\StockAdjustmentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentStockAdjustmentRepository implements StockAdjustmentRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return StockAdjustment::query()
            ->with([
                'warehouse.branch',
                'creator',
                'approver',
                'items.inventoryItem.unit',
            ])
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->when(
                !empty($filters['branch_ids']),
                function (Builder $query) use ($filters) {
                    $query->whereHas('warehouse', function (Builder $warehouseQuery) use ($filters) {
                        $warehouseQuery->whereIn('branch_id', $filters['branch_ids']);
                    });
                }
            )
            ->when(
                array_key_exists('branch_ids', $filters) && empty($filters['branch_ids']),
                function (Builder $query) {
                    $query->whereRaw('1 = 0');
                }
            )
            ->when(
                !empty($filters['search']),
                function (Builder $query) use ($filters) {
                    $search = $filters['search'];

                    $query->where(function (Builder $searchQuery) use ($search) {
                        $searchQuery
                            ->where('adjustment_number', 'like', "%{$search}%")
                            ->orWhere('reason', 'like', "%{$search}%")
                            ->orWhereHas('warehouse', function (Builder $warehouseQuery) use ($search) {
                                $warehouseQuery->where('name', 'like', "%{$search}%");
                            });
                    });
                }
            )
            ->when(
                !empty($filters['warehouse_id']),
                fn (Builder $query) => $query->where('warehouse_id', $filters['warehouse_id'])
            )
            ->when(
                !empty($filters['status']),
                fn (Builder $query) => $query->where('status', $filters['status'])
            )
            ->when(
                !empty($filters['date_from']),
                fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['date_from'])
            )
            ->when(
                !empty($filters['date_to']),
                fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['date_to'])
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $adjustmentId
    ): StockAdjustment {
        return StockAdjustment::query()
            ->with([
                'warehouse.branch',
                'creator',
                'approver',
                'items.inventoryItem.unit',
                'items.inventoryItem.ingredient',
                'items.inventoryItem.productVariation.product',
            ])
            ->whereHas('warehouse.branch', function (Builder $query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->findOrFail($adjustmentId);
    }

    public function create(array $data): StockAdjustment
    {
        return StockAdjustment::create($data);
    }

    public function update(
        StockAdjustment $adjustment,
        array $data
    ): StockAdjustment {
        $adjustment->update($data);

        return $adjustment->refresh();
    }

    public function delete(StockAdjustment $adjustment): bool
    {
        return (bool) $adjustment->delete();
    }

    public function adjustmentNumberExists(
        int $warehouseId,
        string $adjustmentNumber,
        ?int $exceptId = null
    ): bool {
        return StockAdjustment::query()
            ->where('warehouse_id', $warehouseId)
            ->where('adjustment_number', $adjustmentNumber)
            ->when(
                $exceptId,
                fn (Builder $query) => $query->where('id', '!=', $exceptId)
            )
            ->exists();
    }
}
