<?php

namespace App\Http\Http\Repositories\Eloquent;

use App\Http\Repositories\Interfaces\BranchTaxRateRepositoryInterface;
use App\Models\Branch;
use App\Models\BranchTaxRate;
use App\Models\TaxRate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentBranchTaxRateRepository implements BranchTaxRateRepositoryInterface
{
    public function paginateForTaxRate(
        int $restaurantId,
        int $taxRateId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return BranchTaxRate::query()
            ->where('tax_rate_id', $taxRateId)
            ->whereHas('taxRate', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->with([
                'branch',
                'creator',
                'taxRate',
            ])
            ->when(
                !empty($filters['search']),
                function ($query) use ($filters) {
                    $search = $filters['search'];

                    $query->whereHas('branch', function ($branchQuery) use ($search) {
                        $branchQuery->where(function ($nestedQuery) use ($search) {
                            $nestedQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('branch_code', 'like', "%{$search}%");
                        });
                    });
                }
            )
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn ($query) => $query->where(
                    'is_active',
                    (bool) $filters['is_active']
                )
            )
            ->when(
                isset($filters['is_default']) && $filters['is_default'] !== '',
                fn ($query) => $query->where(
                    'is_default',
                    (bool) $filters['is_default']
                )
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findBranch(
        int $restaurantId,
        int $branchId
    ): ?Branch {
        return Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->whereKey($branchId)
            ->first();
    }

    public function findTaxRate(
        int $restaurantId,
        int $taxRateId
    ): ?TaxRate {
        return TaxRate::query()
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->whereKey($taxRateId)
            ->first();
    }

    public function findById(
        int $restaurantId,
        int $id
    ): ?BranchTaxRate {
        return BranchTaxRate::query()
            ->whereKey($id)
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->whereHas('taxRate', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->with([
                'branch',
                'taxRate',
                'creator',
            ])
            ->first();
    }

    public function findByBranchAndTaxRateForUpdate(
        int $branchId,
        int $taxRateId
    ): ?BranchTaxRate {
        return BranchTaxRate::query()
            ->where('branch_id', $branchId)
            ->where('tax_rate_id', $taxRateId)
            ->lockForUpdate()
            ->first();
    }

    public function create(array $data): BranchTaxRate
    {
        $branchTaxRate = BranchTaxRate::create($data);

        return $branchTaxRate->refresh();
    }

    public function update(
        BranchTaxRate $branchTaxRate,
        array $data
    ): BranchTaxRate {
        $branchTaxRate->fill($data);
        $branchTaxRate->save();

        return $branchTaxRate->refresh();
    }

    public function delete(BranchTaxRate $branchTaxRate): bool
    {
        return (bool) $branchTaxRate->delete();
    }

    public function clearDefaultForBranch(
        int $branchId,
        ?int $exceptId = null
    ): void {
        BranchTaxRate::query()
            ->where('branch_id', $branchId)
            ->where('is_default', true)
            ->when(
                $exceptId !== null,
                fn ($query) => $query->where('id', '!=', $exceptId)
            )
            ->update([
                'is_default' => false,
            ]);
    }

    public function findActiveDefaultForBranch(int $branchId): ?BranchTaxRate {
        return BranchTaxRate::query()
            ->with('taxRate')
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->where('is_default', true)
            ->whereHas('taxRate', function ($query) {
                $query->where('is_active', true);
            })
            ->first();
    }
}