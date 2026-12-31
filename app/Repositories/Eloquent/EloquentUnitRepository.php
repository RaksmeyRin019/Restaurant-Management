<?php

namespace App\Repositories\Eloquent;

use App\Models\Unit;
use App\Repositories\Contracts\UnitRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentUnitRepository implements UnitRepositoryInterface
{
    public function paginate(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {

        return Unit::query()
            ->when(
                !empty($filters['search']),
                function ($query) use ($filters) {
                    $search = $filters['search'];

                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('abbreviation', 'like', "%{$search}%")
                            ->orWhere('unit_type', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                isset($filters['unit_type']) && $filters['unit_type'] !== '',
                fn ($query) => $query->where(
                    'unit_type',
                    $filters['unit_type']
                )
            )
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                fn ($query) => $query->where(
                    'is_active',
                    $filters['is_active']
                )
            )
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getAll(): Collection
    {
        return Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function findById(int $id): Unit
    {
        return Unit::findOrFail($id);
    }

    public function create(array $data): Unit
    {
        return Unit::create($data);
    }

    public function update(int $id, array $data): Unit
    {
        $unit = $this->findById($id);

        $unit->update($data);

        return $unit->refresh();
    }

    public function delete(int $id): bool
    {
        $unit = $this->findById($id);

        return (bool) $unit->delete();
    }

    public function abbreviationExists(
        string $abbreviation,
        ?int $ignoreId = null
    ): bool {

        return Unit::query()
            ->where('abbreviation', $abbreviation)
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }
}
