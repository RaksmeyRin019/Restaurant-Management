<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return User::query()
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function paginateStaff(
        int $restaurantId,
        ?array $branchIds,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = User::query()
            ->where('restaurant_id', $restaurantId)
            ->whereDoesntHave('roles', function (Builder $roleQuery) {
                $roleQuery->where('name', 'super_admin');
            })
            ->with([
                'roles',
                'branches' => function ($branchQuery) {
                    $branchQuery->wherePivot('status', 'active')
                        ->orderBy('branches.name');
                },
            ]);

        $this->applyBranchScope($query, $branchIds);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];

            $query->whereHas('branches', function (Builder $branchQuery) use ($branchId) {
                $branchQuery
                    ->where('branches.id', $branchId)
                    ->wherePivot('status', 'active');
            });
        }

        if (!empty($filters['role'])) {
            $query->whereHas('roles', function (Builder $roleQuery) use ($filters) {
                $roleQuery->where('name', $filters['role']);
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where(
                'is_active',
                $filters['status'] === 'active'
            );
        }

        return $query
            ->latest('users.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findStaffById(
        int $restaurantId,
        int $userId,
        ?array $branchIds = null
    ): ?User {
        $query = User::query()
            ->where('restaurant_id', $restaurantId)
            ->whereKey($userId)
            ->whereDoesntHave('roles', function (Builder $roleQuery) {
                $roleQuery->where('name', 'super_admin');
            })
            ->with([
                'roles',
                'branches' => function ($branchQuery) {
                    $branchQuery->wherePivot('status', 'active')
                        ->orderBy('branches.name');
                },
            ]);

        $this->applyBranchScope($query, $branchIds);

        return $query->first();
    }

    /**
     * Apply the accessible branch scope.
     *
     * Null means all branches in the restaurant.
     * An empty array means no accessible branches.
     */
    private function applyBranchScope(
        Builder $query,
        ?array $branchIds
    ): void {
        if ($branchIds === null) {
            return;
        }

        if (empty($branchIds)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereHas('branches', function (Builder $branchQuery) use ($branchIds) {
            $branchQuery
                ->whereIn('branches.id', $branchIds)
                ->wherePivot('status', 'active');
        });
    }


    public function createStaff(array $data): User
    {
        return User::query()->create($data);
    }

    public function updateStaff(User $user, array $data): User
    {
        $user->update($data);

        return $user->refresh();
    }

}
