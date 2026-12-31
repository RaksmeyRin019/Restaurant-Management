<?php

namespace App\Http\Repositories\Interfaces;

use App\Models\Branch;
use App\Models\BranchTaxRate;
use App\Models\TaxRate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BranchTaxRateRepositoryInterface
{
    public function paginateForTaxRate(
        int $restaurantId,
        int $taxRateId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findBranch(
        int $restaurantId,
        int $branchId
    ): ?Branch;

    public function findTaxRate(
        int $restaurantId,
        int $taxRateId
    ): ?TaxRate;

    public function findById(
        int $restaurantId,
        int $id
    ): ?BranchTaxRate;

    public function findByBranchAndTaxRateForUpdate(
        int $branchId,
        int $taxRateId
    ): ?BranchTaxRate;

    public function create(array $data): BranchTaxRate;

    public function update(
        BranchTaxRate $branchTaxRate,
        array $data
    ): BranchTaxRate;

    public function delete(BranchTaxRate $branchTaxRate): bool;

    public function clearDefaultForBranch(
        int $branchId,
        ?int $exceptId = null
    ): void;

    public function findActiveDefaultForBranch(
        int $branchId
    ): ?BranchTaxRate;
}