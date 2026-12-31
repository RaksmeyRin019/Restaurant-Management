<?php

namespace App\Repositories\Eloquent;

use App\Models\Branch;
use App\Models\RestaurantTable;
use App\Repositories\Contracts\RestaurantTableRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentRestaurantTableRepository implements RestaurantTableRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        ?array $branchIds = null,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        return RestaurantTable::query()
            ->with('branch:id,name,restaurant_id')
            ->whereHas('branch', function (Builder $query) use (
                $restaurantId,
                $branchIds
            ) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');

                if ($branchIds !== null) {
                    $query->whereIn('id', $branchIds);
                }
            })
            ->when(
                !empty($filters['branch_id']),
                fn (Builder $query) => $query->where(
                    'branch_id',
                    $filters['branch_id']
                )
            )
            ->when(
                !empty($filters['search']),
                function (Builder $query) use ($filters) {
                    $search = trim($filters['search']);

                    $query->where(function (Builder $subQuery) use ($search) {
                        $subQuery->where('table_number', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('floor', 'like', "%{$search}%")
                            ->orWhere('zone', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                isset($filters['status']) && $filters['status'] !== '',
                fn (Builder $query) => $query->where(
                    'status',
                    $filters['status']
                )
            )
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn (Builder $query) => $query->where(
                    'is_active',
                    (bool) $filters['is_active']
                )
            )
            ->when(
                !empty($filters['floor']),
                fn (Builder $query) => $query->where(
                    'floor',
                    $filters['floor']
                )
            )
            ->orderBy('branch_id')
            ->orderBy('table_number')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $tableId,
        ?array $branchIds = null
    ): ?RestaurantTable {
        return RestaurantTable::query()
            ->with([
                'branch',
                'sessions' => fn ($query) => $query
                    ->latest('started_at')
                    ->limit(10),
            ])
            ->whereKey($tableId)
            ->whereHas('branch', function (Builder $query) use (
                $restaurantId,
                $branchIds
            ) {
                $query->where('restaurant_id', $restaurantId);

                if ($branchIds !== null) {
                    $query->whereIn('id', $branchIds);
                }
            })
            ->first();
    }

    public function findByIdForUpdate(
        int $restaurantId,
        int $tableId
    ): ?RestaurantTable {
        return RestaurantTable::query()
            ->whereKey($tableId)
            ->whereHas('branch', fn (Builder $query) =>
                $query->where('restaurant_id', $restaurantId)
            )
            ->lockForUpdate()
            ->first();
    }

    public function create(array $data): RestaurantTable
    {
        return RestaurantTable::create($data);
    }

    public function update(
        RestaurantTable $table,
        array $data
    ): RestaurantTable {
        $table->update($data);

        return $table->refresh()->load('branch');
    }

    public function delete(RestaurantTable $table): bool
    {
        return (bool) $table->delete();
    }

    public function tableNumberExists(
        int $branchId,
        string $tableNumber,
        ?int $ignoreId = null
    ): bool {
        return RestaurantTable::withTrashed()
            ->where('branch_id', $branchId)
            ->where('table_number', $tableNumber)
            ->when(
                $ignoreId,
                fn (Builder $query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    public function branchBelongsToRestaurant(
        int $restaurantId,
        int $branchId
    ): bool {
        return Branch::query()
            ->whereKey($branchId)
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->exists();
    }
}
