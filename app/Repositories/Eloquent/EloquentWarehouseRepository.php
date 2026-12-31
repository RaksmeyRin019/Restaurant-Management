<?php

namespace App\Repositories\Eloquent;

use App\Models\Branch;
use App\Models\User;
use App\Models\Warehouse;
use App\Repositories\Contracts\WarehouseRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentWarehouseRepository implements WarehouseRepositoryInterface
{
    public function paginate(User $user,array $filters = [],int $perPage = 10): LengthAwarePaginator {
        $query = Warehouse::query()
            ->with('branch')
            ->whereHas('branch', function (Builder $branchQuery) use ($user) {
                $this->applyBranchAccessScope($branchQuery, $user);
            });

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('warehouse_code', 'like', "%{$search}%")
                    ->orWhere('warehouse_type', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (array_key_exists('is_default', $filters)
            && $filters['is_default'] !== null
            && $filters['is_default'] !== '') {
            $query->where('is_default', (bool) $filters['is_default']);
        }

        return $query
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getAccessibleWarehouses( User $user,?int $branchId = null): Collection {
        $query = Warehouse::query()
            ->with('branch')
            ->whereHas('branch', function (Builder $branchQuery) use ($user) {
                $this->applyBranchAccessScope($branchQuery, $user);
            });

        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        }

        return $query
            ->orderBy('name')
            ->get();
    }

    public function findById(User $user, int $id): Warehouse
    {
        return Warehouse::query()
            ->with('branch.restaurant')
            ->whereHas('branch', function (Builder $branchQuery) use ($user) {
                $this->applyBranchAccessScope($branchQuery, $user);
            })
            ->findOrFail($id);
    }

    public function create(array $data): Warehouse
    {
        return Warehouse::create($data);
    }

    public function update(int $id, array $data): Warehouse
    {
        $warehouse = Warehouse::findOrFail($id);

        $warehouse->update($data);

        return $warehouse->fresh(['branch']);
    }

    public function delete(int $id): bool
    {
        $warehouse = Warehouse::findOrFail($id);

        return (bool) $warehouse->delete();
    }

    public function warehouseCodeExists(int $branchId,string $warehouseCode,?int $ignoreId = null): bool {
        return Warehouse::withTrashed()
            ->where('branch_id', $branchId)
            ->where('warehouse_code', $warehouseCode)
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    public function hasOtherDefaultWarehouse(int $branchId,?int $ignoreId = null): bool {
        return Warehouse::query()
            ->where('branch_id', $branchId)
            ->where('is_default', true)
            ->when(
                $ignoreId !== null,
                fn (Builder $query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    private function applyBranchAccessScope(Builder $query,User $user): void {
        if ($user->hasRole('super_admin')) {
            return;
        }

        if ($user->hasRole('restaurant_admin')) {
            $query->where('restaurant_id', $user->restaurant_id);
            return;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            $query->whereHas('users', function (Builder $userQuery) use ($user) {
                $userQuery
                    ->where('users.id', $user->id)
                    ->where('user_branches.status', 'active');
            });

            return;
        }

        $query->whereRaw('1 = 0');
    }
}
