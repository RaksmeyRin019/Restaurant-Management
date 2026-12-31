<?php

namespace App\Repositories\Eloquent;

use App\Models\TaxRate;
use App\Repositories\Interfaces\TaxRateRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentTaxRateRepository implements TaxRateRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return TaxRate::query()
            ->where('restaurant_id', $restaurantId)
            ->with('creator')
            ->when(
                !empty($filters['search']),
                function ($query) use ($filters) {
                    $search = $filters['search'];

                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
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
                !empty($filters['tax_type']),
                fn ($query) => $query->where(
                    'tax_type',
                    $filters['tax_type']
                )
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(int $restaurantId, int $id): ?TaxRate
    {
        return TaxRate::query()
            ->where('restaurant_id', $restaurantId)
            ->with([
                'creator',
                'branchTaxRates.branch',
            ])
            ->whereKey($id)
            ->first();
    }

    public function create(array $data): TaxRate
    {
        return TaxRate::create($data);
    }

    public function update(
        TaxRate $taxRate,
        array $data
    ): TaxRate {
        $taxRate->update($data);

        return $taxRate->refresh();
    }

    public function delete(TaxRate $taxRate): bool
    {
        return (bool) $taxRate->delete();
    }

    public function codeExists(
        int $restaurantId,
        string $code,
        ?int $ignoreId = null
    ): bool {
        return TaxRate::withTrashed()
            ->where('restaurant_id', $restaurantId)
            ->where('code', $code)
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }
}