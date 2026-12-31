<?php

namespace App\Services\Interfaces;

use App\Models\BranchTaxRate;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BranchTaxRateServiceInterface
{
    public function getAssignments(
        User $user,
        int $restaurantId,
        int $taxRateId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAssignment(
        User $user,
        int $restaurantId,
        int $id
    ): BranchTaxRate;

    public function createAssignment(
        User $user,
        int $restaurantId,
        array $data
    ): BranchTaxRate;

    public function updateAssignment(
        User $user,
        int $restaurantId,
        int $id,
        array $data
    ): BranchTaxRate;

    public function deleteAssignment(
        User $user,
        int $restaurantId,
        int $id
    ): bool;

    public function getActiveDefaultForBranch(
        int $branchId
    ): ?\App\Models\BranchTaxRate;
}
