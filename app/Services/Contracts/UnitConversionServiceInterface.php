<?php

namespace App\Services\Contracts;

use App\Models\UnitConversion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UnitConversionServiceInterface
{
    public function getConversions(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAllConversions(): Collection;

    public function getConversion(int $id): UnitConversion;

    public function createConversion(array $data): UnitConversion;

    public function updateConversion(
        int $id,
        array $data
    ): UnitConversion;

    public function deleteConversion(int $id): bool;

    public function convertQuantity(
        float $quantity,
        int $fromUnitId,
        int $toUnitId
    ): float;

    public function hasConversion(
        int $fromUnitId,
        int $toUnitId
    ): bool;
}
