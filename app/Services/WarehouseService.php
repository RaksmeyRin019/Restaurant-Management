<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use App\Models\Warehouse;
use App\Repositories\Contracts\WarehouseRepositoryInterface;
use App\Services\Contracts\WarehouseServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseService implements WarehouseServiceInterface
{
    public function __construct(
        protected WarehouseRepositoryInterface $warehouseRepository
    ) {}

    public function getWarehouses(
        User $user,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->warehouseRepository->paginate(
            $user,
            $filters,
            $perPage
        );
    }

    public function getAccessibleWarehouses(
        User $user,
        ?int $branchId = null
    ): Collection {
        return $this->warehouseRepository->getAccessibleWarehouses(
            $user,
            $branchId
        );
    }

    public function getWarehouse(
        User $user,
        int $id
    ): Warehouse {
        return $this->warehouseRepository->findById($user, $id);
    }

    public function createWarehouse(
        User $user,
        array $data
    ): Warehouse {
        $branch = $this->getAccessibleBranch($user, (int) $data['branch_id']);

        $data['branch_id'] = $branch->id;

        $this->validateWarehouseCode(
            $branch->id,
            $data['warehouse_code']
        );

        return DB::transaction(function () use ($data, $branch) {
            if (!empty($data['is_default'])) {
                $this->clearDefaultWarehouse($branch->id);
            }

            return $this->warehouseRepository->create($data);
        });
    }

    public function updateWarehouse(
        User $user,
        int $id,
        array $data
    ): Warehouse {
        $warehouse = $this->warehouseRepository->findById($user, $id);

        $branch = $this->getAccessibleBranch(
            $user,
            $warehouse->branch_id
        );

        if (isset($data['branch_id'])
            && (int) $data['branch_id'] !== $warehouse->branch_id) {
            throw ValidationException::withMessages([
                'branch_id' => 'Moving a warehouse to another branch is not allowed.',
            ]);
        }

        $data['branch_id'] = $warehouse->branch_id;

        $this->validateWarehouseCode(
            $warehouse->branch_id,
            $data['warehouse_code'],
            $warehouse->id
        );

        return DB::transaction(function () use ($data, $warehouse, $branch) {
            if (!empty($data['is_default'])) {
                $this->clearDefaultWarehouse(
                    $branch->id,
                    $warehouse->id
                );
            }

            return $this->warehouseRepository->update(
                $warehouse->id,
                $data
            );
        });
    }

    public function deleteWarehouse(
        User $user,
        int $id
    ): bool {
        $warehouse = $this->warehouseRepository->findById($user, $id);

        $this->getAccessibleBranch($user, $warehouse->branch_id);

        $this->ensureWarehouseCanBeDeleted($warehouse);

        return DB::transaction(function () use ($warehouse) {
            return $this->warehouseRepository->delete($warehouse->id);
        });
    }

    
    private function getAccessibleBranch(
        User $user,
        int $branchId
    ): Branch {
        $query = Branch::query()->whereKey($branchId);

        if ($user->hasRole('super_admin')) {
            return $query->firstOrFail();
        }

        if ($user->hasRole('restaurant_admin')) {
            $query->where('restaurant_id', $user->restaurant_id);
        } elseif ($user->hasAnyRole(['branch_manager', 'staff'])) {
            $query->whereHas('users', function ($userQuery) use ($user) {
                $userQuery
                    ->where('users.id', $user->id)
                    ->where('user_branches.status', 'active');
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        $branch = $query->first();

        if (!$branch) {
            throw ValidationException::withMessages([
                'branch_id' => 'You are not authorized to access this branch.',
            ]);
        }

        return $branch;
    }


    private function validateWarehouseCode(
        int $branchId,
        string $warehouseCode,
        ?int $ignoreId = null
    ): void {
        if ($this->warehouseRepository->warehouseCodeExists(
            $branchId,
            $warehouseCode,
            $ignoreId
        )) {
            throw ValidationException::withMessages([
                'warehouse_code' => 'This warehouse code already exists in this branch.',
            ]);
        }
    }

    private function clearDefaultWarehouse(int $branchId,?int $ignoreId = null): void {
        Warehouse::query()
            ->where('branch_id', $branchId)
            ->where('is_default', true)
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->update(['is_default' => false]);
    }

    private function ensureWarehouseCanBeDeleted(
        Warehouse $warehouse
    ): void {
        $hasStocks = DB::table('inventory_stocks')
            ->where('warehouse_id', $warehouse->id)
            ->exists();

        $hasTransactions = DB::table('inventory_transactions')
            ->where('warehouse_id', $warehouse->id)
            ->exists();

        $hasAdjustments = DB::table('stock_adjustments')
            ->where('warehouse_id', $warehouse->id)
            ->exists();

        $hasOutgoingTransfers = DB::table('stock_transfers')
            ->where('from_warehouse_id', $warehouse->id)
            ->exists();

        $hasIncomingTransfers = DB::table('stock_transfers')
            ->where('to_warehouse_id', $warehouse->id)
            ->exists();

        if (
            $hasStocks ||
            $hasTransactions ||
            $hasAdjustments ||
            $hasOutgoingTransfers ||
            $hasIncomingTransfers
        ) {
            throw ValidationException::withMessages([
                'warehouse' => 'This warehouse cannot be deleted because it has stock or inventory history.',
            ]);
        }
    }
}
