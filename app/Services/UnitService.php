<?php

namespace App\Services;

use App\Models\Unit;
use App\Repositories\Contracts\UnitRepositoryInterface;
use App\Services\Contracts\UnitServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnitService implements UnitServiceInterface
{
    public function __construct(
        protected UnitRepositoryInterface $unitRepository
    ) {}

    public function getUnits(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->unitRepository->paginate($filters, $perPage);
    }

    public function getAllUnits(): Collection
    {
        return $this->unitRepository->getAll();
    }

    public function getUnit(int $id): Unit
    {
        return $this->unitRepository->findById($id);
    }

    public function createUnit(array $data): Unit
    {
        $this->validateAbbreviation($data['abbreviation']);

        return DB::transaction(function () use ($data) {
            return $this->unitRepository->create($data);
        });
    }

    public function updateUnit(int $id, array $data): Unit
    {
        $unit = $this->unitRepository->findById($id);

        $this->validateAbbreviation(
            $data['abbreviation'],
            $unit->id
        );

        return DB::transaction(function () use ($id, $data) {
            return $this->unitRepository->update($id, $data);
        });
    }

    public function deleteUnit(int $id): bool
    {
        $unit = $this->unitRepository->findById($id);

        $this->ensureUnitCanBeDeleted($unit);

        return DB::transaction(function () use ($id) {
            return $this->unitRepository->delete($id);
        });
    }

    private function validateAbbreviation(
        string $abbreviation,
        ?int $ignoreId = null
    ): void {
        if ($this->unitRepository->abbreviationExists(
            $abbreviation,
            $ignoreId
        )) {
            throw ValidationException::withMessages([
                'abbreviation' => 'This unit abbreviation already exists.',
            ]);
        }
    }

    private function ensureUnitCanBeDeleted(Unit $unit): void
    {
        $hasIngredients = $unit->ingredients()->exists();

        $hasConversionsFrom = $unit->conversionsFrom()->exists();

        $hasConversionsTo = $unit->conversionsTo()->exists();

        if (
            $hasIngredients ||
            $hasConversionsFrom ||
            $hasConversionsTo
        ) {
            throw ValidationException::withMessages([
                'unit' => 'This unit cannot be deleted because it is used by ingredients or unit conversions.',
            ]);
        }
    }
}
