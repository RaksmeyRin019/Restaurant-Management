<?php

namespace App\Services\Contracts;

use App\Models\Unit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UnitServiceInterface
{
    public function getUnits(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getAllUnits(): Collection;

    public function getUnit(int $id): Unit;

    public function createUnit(array $data): Unit;

    public function updateUnit(int $id, array $data): Unit;

    public function deleteUnit(int $id): bool;
}
