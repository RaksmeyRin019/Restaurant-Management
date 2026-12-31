<?php

namespace App\Repositories\Eloquent;

use App\Models\Branch;
use App\Models\User;
use App\Repositories\Contracts\BranchRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Ramsey\Collection\Collection;
use Illuminate\Database\Eloquent\Builder;

class EloquentBranchRepository implements BranchRepositoryInterface
{
    public function paginate(User $user,array $filters = [], int $perPage = 10): LengthAwarePaginator {
        $query = Branch::query()
            ->with('restaurant:id,name');

        $this->applyAccessScope($query, $user);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('branch_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('province', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['restaurant_id'])) {
            $query->where('restaurant_id', $filters['restaurant_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getAccessibleBranches(User $user): Collection
    {
        $query = Branch::query()
            ->orderBy('name');

        $this->applyAccessScope($query, $user);

        return $query->get();
    }

    public function findById(User $user, int $id): Branch
    {
        $query = Branch::query()
            ->with([
                'restaurant',
                'warehouses',
                'users',
                'restaurantTables',
            ]);

        $this->applyAccessScope($query, $user);

        $branch = $query->find($id);

        if (!$branch) {
            throw (new ModelNotFoundException())
                ->setModel(Branch::class, [$id]);
        }

        return $branch;
    }

    public function create(array $data): Branch
    {
        return Branch::create($data);
    }

    public function update(int $id, array $data): Branch
    {
        $branch = Branch::findOrFail($id);

        $branch->update($data);

        return $branch->refresh();
    }

    public function delete(int $id): bool
    {
        $branch = Branch::findOrFail($id);

        return (bool) $branch->delete();
    }

    public function branchCodeExists(int $restaurantId,string $branchCode,?int $ignoreId = null): bool {
        return Branch::withTrashed()
            ->where('restaurant_id', $restaurantId)
            ->where('branch_code', $branchCode)
            ->when(
                $ignoreId,
                fn (Builder $query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    
    private function applyAccessScope(Builder $query,User $user): void {
        if ($user->hasRole('super_admin')) {
            return;
        }

        if ($user->hasRole('restaurant_admin')) {
            $query->where('restaurant_id', $user->restaurant_id);

            return;
        }

        if (!$user->hasAnyRole(['branch_manager', 'staff'])) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereHas('users', function (Builder $builder) use ($user) {
            $builder->where('users.id', $user->id)
                ->where('user_branches.status', 'active');
        });
    }

}
