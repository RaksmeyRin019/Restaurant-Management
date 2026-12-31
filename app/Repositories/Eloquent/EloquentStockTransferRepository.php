<?php

namespace App\Repositories\Eloquent;

use App\Models\StockTransfer;
use App\Repositories\Contracts\StockTransferRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentStockTransferRepository implements StockTransferRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = StockTransfer::query()
            ->with([
                'fromWarehouse.branch',
                'toWarehouse.branch',
                'creator',
                'shipper',
                'receiver',
                'items.inventoryItem.unit',
            ])
            ->whereHas('fromWarehouse.branch', function ($q) use ($restaurantId) {
                $q->where('restaurant_id', $restaurantId);
            });

        if (!empty($filters['branch_ids'])) {
            $branchIds = $filters['branch_ids'];

            $query->where(function ($q) use ($branchIds) {
                $q->whereHas('fromWarehouse', function ($warehouseQuery) use ($branchIds) {
                    $warehouseQuery->whereIn('branch_id', $branchIds);
                })->orWhereHas('toWarehouse', function ($warehouseQuery) use ($branchIds) {
                    $warehouseQuery->whereIn('branch_id', $branchIds);
                });
            });
        } elseif (array_key_exists('branch_ids', $filters)) {
            $query->whereRaw('1 = 0');
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('fromWarehouse', function ($warehouseQuery) use ($search) {
                        $warehouseQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('toWarehouse', function ($warehouseQuery) use ($search) {
                        $warehouseQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['from_warehouse_id'])) {
            $query->where('from_warehouse_id', $filters['from_warehouse_id']);
        }

        if (!empty($filters['to_warehouse_id'])) {
            $query->where('to_warehouse_id', $filters['to_warehouse_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $transferId
    ): StockTransfer {
        return StockTransfer::query()
            ->with([
                'fromWarehouse.branch',
                'toWarehouse.branch',
                'creator',
                'shipper',
                'receiver',
                'items.inventoryItem.unit',
                'items.inventoryItem.ingredient',
                'items.inventoryItem.productVariation.product',
            ])
            ->whereHas('fromWarehouse.branch', function ($q) use ($restaurantId) {
                $q->where('restaurant_id', $restaurantId);
            })
            ->whereKey($transferId)
            ->firstOrFail();
    }

    public function create(array $data): StockTransfer
    {
        return StockTransfer::create($data);
    }

    public function update(
        StockTransfer $transfer,
        array $data
    ): StockTransfer {
        $transfer->update($data);

        return $transfer->refresh();
    }

    public function delete(StockTransfer $transfer): bool
    {
        return (bool) $transfer->delete();
    }

    public function transferNumberExists(
        string $transferNumber,
        ?int $exceptId = null
    ): bool {
        $query = StockTransfer::query()
            ->where('transfer_number', $transferNumber);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->exists();
    }
}
