<?php

namespace App\Services\Contracts;

use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SupplierServiceInterface
{
    public function getSuppliers(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getSupplier(
        int $restaurantId,
        int $supplierId
    ): Supplier;

    public function createSupplier(
        int $restaurantId,
        array $data
    ): Supplier;

    public function updateSupplier(
        int $restaurantId,
        int $supplierId,
        array $data
    ): Supplier;

    public function deleteSupplier(
        int $restaurantId,
        int $supplierId
    ): bool;
}
