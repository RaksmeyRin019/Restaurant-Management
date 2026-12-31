<?php

namespace App\Repositories\Interfaces;

use App\Models\TaxRate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TaxRateRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $id
    ): ?TaxRate;

    public function create(array $data): TaxRate;

    public function update(
        TaxRate $taxRate,
        array $data
    ): TaxRate;

    public function delete(TaxRate $taxRate): bool;

    public function codeExists(
        int $restaurantId,
        string $code,
        ?int $ignoreId = null
    ): bool;
}