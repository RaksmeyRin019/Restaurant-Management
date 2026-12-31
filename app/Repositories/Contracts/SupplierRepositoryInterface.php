<?php

namespace App\Repositories\Contracts;

use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SupplierRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $supplierId
    ): Supplier;

    public function create(array $data): Supplier;

    public function update(
        Supplier $supplier,
        array $data
    ): Supplier;

    public function delete(Supplier $supplier): bool;

    public function supplierCodeExists(
        int $restaurantId,
        string $supplierCode,
        ?int $exceptId = null
    ): bool;
}
