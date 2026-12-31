<?php

namespace App\Repositories\Eloquent;

use App\Models\UnitConversion;
use App\Repositories\Contracts\UnitConversionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentUnitConversionRepository implements UnitConversionRepositoryInterface
{
    public function paginate(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return UnitConversion::query()
            ->with(['fromUnit', 'toUnit'])
            ->when(
                !empty($filters['search']),
                function ($query) use ($filters) {
                    $search = $filters['search'];

                    $query->whereHas('fromUnit', function ($unitQuery) use ($search) {
                        $unitQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('abbreviation', 'like', "%{$search}%");
                    })->orWhereHas('toUnit', function ($unitQuery) use ($search) {
                        $unitQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('abbreviation', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                !empty($filters['from_unit_id']),
                fn ($query) => $query->where(
                    'from_unit_id',
                    $filters['from_unit_id']
                )
            )
            ->when(
                !empty($filters['to_unit_id']),
                fn ($query) => $query->where(
                    'to_unit_id',
                    $filters['to_unit_id']
                )
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getAll(): Collection
    {
        return UnitConversion::query()
            ->with(['fromUnit', 'toUnit'])
            ->latest('id')
            ->get();
    }

    public function findById(int $id): UnitConversion
    {
        return UnitConversion::query()
            ->with(['fromUnit', 'toUnit'])
            ->findOrFail($id);
    }

    public function create(array $data): UnitConversion
    {
        $conversion = UnitConversion::create($data);

        return $conversion->load(['fromUnit', 'toUnit']);
    }

    public function update(
        int $id,
        array $data
    ): UnitConversion {
        $conversion = $this->findById($id);

        $conversion->update($data);

        return $conversion->fresh(['fromUnit', 'toUnit']);
    }

    public function delete(int $id): bool
    {
        $conversion = $this->findById($id);

        return (bool) $conversion->delete();
    }

    public function conversionExists(
        int $fromUnitId,
        int $toUnitId,
        ?int $ignoreId = null
    ): bool {
        return UnitConversion::query()
            ->where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    public function findByUnitPair(
        int $fromUnitId,
        int $toUnitId
    ): ?UnitConversion {
        return UnitConversion::query()
            ->with(['fromUnit', 'toUnit'])
            ->where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->first();
    }
}
