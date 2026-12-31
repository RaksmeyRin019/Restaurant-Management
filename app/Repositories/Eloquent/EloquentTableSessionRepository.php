<?php

namespace App\Repositories\Eloquent;

use App\Models\TableSession;
use App\Repositories\Contracts\TableSessionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentTableSessionRepository implements TableSessionRepositoryInterface
{
    public function paginate(
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        return TableSession::query()
            ->with([
                'restaurantTable.branch',
                'opener',
            ])
            ->when(
                $filters['restaurant_id'] ?? null,
                fn ($query, $restaurantId) => $query->whereHas(
                    'restaurantTable.branch',
                    fn ($branchQuery) => $branchQuery->where(
                        'restaurant_id',
                        $restaurantId
                    )
                )
            )
            ->when(
                $filters['branch_ids'] ?? null,
                fn ($query, $branchIds) => $query->whereHas(
                    'restaurantTable',
                    fn ($tableQuery) => $tableQuery->whereIn(
                        'branch_id',
                        $branchIds
                    )
                )
            )
            ->when(
                $filters['restaurant_table_id'] ?? null,
                fn ($query, $tableId) => $query->where(
                    'restaurant_table_id',
                    $tableId
                )
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where(
                    'status',
                    $status
                )
            )
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery
                            ->where('session_number', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%")
                            ->orWhere('customer_phone', 'like', "%{$search}%")
                            ->orWhereHas(
                                'restaurantTable',
                                fn ($tableQuery) => $tableQuery
                                    ->where('table_number', 'like', "%{$search}%")
                                    ->orWhere('name', 'like', "%{$search}%")
                            );
                    });
                }
            )
            ->latest('started_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(int $id): ?TableSession
    {
        return TableSession::query()
            ->with([
                'restaurantTable.branch',
                'opener',
                'orders',
            ])
            ->find($id);
    }

    public function findByIdForUpdate(int $id): ?TableSession
    {
        return TableSession::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->first();
    }

    public function getActiveByTable(
        int $restaurantTableId
    ): ?TableSession {
        return TableSession::query()
            ->where('restaurant_table_id', $restaurantTableId)
            ->where('status', 'active')
            ->latest('id')
            ->first();
    }

    public function getByTable(
        int $restaurantTableId
    ): Collection {
        return TableSession::query()
            ->with('opener')
            ->where('restaurant_table_id', $restaurantTableId)
            ->latest('started_at')
            ->get();
    }

    public function create(array $data): TableSession
    {
        return TableSession::create($data);
    }

    public function update(
        TableSession $session,
        array $data
    ): bool {
        return $session->update($data);
    }

    public function delete(TableSession $session): bool
    {
        return (bool) $session->delete();
    }
}
