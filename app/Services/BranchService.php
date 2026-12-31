<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Services\Contracts\BranchServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Ramsey\Collection\Collection;

class BranchService implements BranchServiceInterface
{
    public function __construct(
        protected BranchRepositoryInterface $branchRepository
    ) {}

    public function getBranches(
        User $user,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->branchRepository->paginate(
            $user,
            $filters,
            $perPage
        );
    }

    public function getAccessibleBranches(User $user): Collection
    {
        return $this->branchRepository->getAccessibleBranches($user);
    }

    public function getBranch(User $user, int $id): Branch
    {
        return $this->branchRepository->findById($user, $id);
    }

    public function createBranch(array $data): Branch
    {
        $this->validateBranchCode(
            (int) $data['restaurant_id'],
            $data['branch_code']
        );

        return DB::transaction(function () use ($data) {
            return $this->branchRepository->create($data);
        });
    }

    public function updateBranch(User $user,int $id,array $data): Branch {
        $branch = $this->getBranch($user, $id);

        $restaurantId = (int) $branch->restaurant_id;

        if (
            isset($data['restaurant_id']) &&
            (int) $data['restaurant_id'] !== $restaurantId
        ) {
            throw ValidationException::withMessages([
                'restaurant_id' => 'A branch cannot be moved to another restaurant.',
            ]);
        }

        $this->validateBranchCode(
            $restaurantId,
            $data['branch_code'] ?? $branch->branch_code,
            $id
        );

        unset($data['restaurant_id']);

        return DB::transaction(function () use ($id, $data) {
            return $this->branchRepository->update($id, $data);
        });
    }

    public function deleteBranch(User $user, int $id): bool
    {
        $branch = $this->getBranch($user, $id);

        if (
            DB::table('warehouses')
                ->where('branch_id', $branch->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'branch' => 'Cannot delete this branch because it has warehouse records.',
            ]);
        }
        if (
            DB::table('restaurant_tables')
                ->where('branch_id', $branch->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'branch' => 'Cannot delete this branch because it has restaurant table records.',
            ]);
        }

        if (
            DB::table('orders')
                ->where('branch_id', $branch->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'branch' => 'Cannot delete this branch because it has order history.',
            ]);
        }
        if (
            DB::table('purchases')
                ->where('branch_id', $branch->id)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'branch' => 'Cannot delete this branch because it has purchase history.',
            ]);
        }

        // Soft delete branch.
        return DB::transaction(function () use ($branch) {
            return $this->branchRepository->delete($branch->id);
        });
    }

    private function validateBranchCode(
        int $restaurantId,
        string $branchCode,
        ?int $ignoreId = null
    ): void {
        if (
            $this->branchRepository->branchCodeExists(
                $restaurantId,
                $branchCode,
                $ignoreId
            )
        ) {
            throw ValidationException::withMessages([
                'branch_code' => 'This branch code already exists in this restaurant.',
            ]);
        }
    }
}
