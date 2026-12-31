<?php

namespace App\Services\Contracts;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Ramsey\Collection\Collection;

interface BranchServiceInterface
{
    public function getBranches(User $user,array $filters = [],int $perPage = 10): LengthAwarePaginator;

    public function getAccessibleBranches(User $user): Collection;

    public function getBranch(User $user, int $id): Branch;

    public function createBranch(array $data): Branch;

    public function updateBranch(User $user,int $id,array $data): Branch;

    public function deleteBranch(User $user,int $id): bool;
    
}
