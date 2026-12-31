<?php

namespace App\Repositories\Eloquent;

use App\Models\Supplier;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentSupplierRepository implements SupplierRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return Supplier::query()
            ->where('restaurant_id', $restaurantId)
            ->when($filters['search'] ?? null, function (
                Builder $query,
                string $search
            ) {
                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery
                        ->where('supplier_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('tax_number', 'like', "%{$search}%");
                });
            })
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn (Builder $query) => $query->where(
                    'is_active',
                    $filters['is_active']
                )
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $supplierId
    ): Supplier {
        return Supplier::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($supplierId);
    }

    public function create(array $data): Supplier
    {
        return Supplier::create($data);
    }

    public function update(
        Supplier $supplier,
        array $data
    ): Supplier {
        $supplier->update($data);

        return $supplier->refresh();
    }

    public function delete(Supplier $supplier): bool
    {
        return (bool) $supplier->delete();
    }

    public function supplierCodeExists(
        int $restaurantId,
        string $supplierCode,
        ?int $exceptId = null
    ): bool {
        return Supplier::withTrashed()
            ->where('restaurant_id', $restaurantId)
            ->where('supplier_code', $supplierCode)
            ->when(
                $exceptId !== null,
                fn (Builder $query) => $query->where('id', '!=', $exceptId)
            )
            ->exists();
    }
}
