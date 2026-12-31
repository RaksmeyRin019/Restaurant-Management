<?php

namespace App\Repositories\Contracts;

use App\Models\UnitConversion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UnitConversionRepositoryInterface
{
    public function paginate(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAll(): Collection;

    public function findById(int $id): UnitConversion;

    public function create(array $data): UnitConversion;

    public function update(
        int $id,
        array $data
    ): UnitConversion;

    public function delete(int $id): bool;

    public function conversionExists(
        int $fromUnitId,
        int $toUnitId,
        ?int $ignoreId = null
    ): bool;

    public function findByUnitPair(
        int $fromUnitId,
        int $toUnitId
    ): ?UnitConversion;
}