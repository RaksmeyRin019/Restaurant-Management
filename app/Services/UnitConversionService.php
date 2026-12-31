<?php

namespace App\Services;

use App\Models\Unit;
use App\Models\UnitConversion;
use App\Repositories\Contracts\UnitConversionRepositoryInterface;
use App\Services\Contracts\UnitConversionServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnitConversionService implements UnitConversionServiceInterface
{
    public function __construct(
        protected UnitConversionRepositoryInterface $conversionRepository
    ) {}

    public function getConversions(
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->conversionRepository->paginate(
            $filters,
            $perPage
        );
    }

    public function getAllConversions(): Collection
    {
        return $this->conversionRepository->getAll();
    }

    public function getConversion(int $id): UnitConversion
    {
        return $this->conversionRepository->findById($id);
    }

    public function createConversion(array $data): UnitConversion
    {
        $this->validateConversion($data);

        return DB::transaction(function () use ($data) {
            return $this->conversionRepository->create($data);
        });
    }

    public function updateConversion(
        int $id,
        array $data
    ): UnitConversion {
        $conversion = $this->getConversion($id);

        $this->validateConversion($data, $id);

        return DB::transaction(function () use ($id, $data) {
            return $this->conversionRepository->update(
                $id,
                $data
            );
        });
    }

    public function deleteConversion(int $id): bool
    {
        $this->getConversion($id);

        return DB::transaction(function () use ($id) {
            return $this->conversionRepository->delete($id);
        });
    }

    private function validateConversion(
        array $data,
        ?int $ignoreId = null
    ): void {
        $fromUnit = Unit::query()->find($data['from_unit_id']);
        $toUnit = Unit::query()->find($data['to_unit_id']);

        if (!$fromUnit || !$toUnit) {
            throw ValidationException::withMessages([
                'from_unit_id' => 'The selected units are invalid.',
            ]);
        }

        if (!$fromUnit->is_active || !$toUnit->is_active) {
            throw ValidationException::withMessages([
                'from_unit_id' => 'Both units must be active.',
            ]);
        }

        if ($fromUnit->id === $toUnit->id) {
            throw ValidationException::withMessages([
                'to_unit_id' => 'Source and target units must be different.',
            ]);
        }

        if ($fromUnit->unit_type !== $toUnit->unit_type) {
            throw ValidationException::withMessages([
                'to_unit_id' => 'Units must have the same unit type.',
            ]);
        }

        if (
            !isset($data['conversion_factor']) ||
            !is_numeric($data['conversion_factor']) ||
            (float) $data['conversion_factor'] <= 0
        ) {
            throw ValidationException::withMessages([
                'conversion_factor' => 'Conversion factor must be greater than zero.',
            ]);
        }

        if (
            $this->conversionRepository->conversionExists(
                (int) $data['from_unit_id'],
                (int) $data['to_unit_id'],
                $ignoreId
            )
        ) {
            throw ValidationException::withMessages([
                'from_unit_id' => 'This unit conversion already exists.',
            ]);
        }
    }

    public function convertQuantity(
        float $quantity,
        int $fromUnitId,
        int $toUnitId
    ): float {
        if ($quantity < 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity cannot be negative.',
            ]);
        }

        if ($fromUnitId === $toUnitId) {
            $unitIsActive = Unit::query()
                ->whereKey($fromUnitId)
                ->where('is_active', true)
                ->exists();

            if (!$unitIsActive) {
                throw ValidationException::withMessages([
                    'unit' => 'The selected unit does not exist or is inactive.',
                ]);
            }

            return $quantity;
        }

        $conversion = $this->conversionRepository
            ->findByUnitPair($fromUnitId, $toUnitId);

        if (!$conversion) {
            throw ValidationException::withMessages([
                'conversion' => 'Conversion rate not found for the selected units.',
            ]);
        }

        if (
            !$conversion->fromUnit ||
            !$conversion->toUnit ||
            !$conversion->fromUnit->is_active ||
            !$conversion->toUnit->is_active
        ) {
            throw ValidationException::withMessages([
                'conversion' => 'Both units must be active.',
            ]);
        }

        if (
            $conversion->fromUnit->unit_type !==
            $conversion->toUnit->unit_type
        ) {
            throw ValidationException::withMessages([
                'conversion' => 'Units must have the same unit type.',
            ]);
        }

        return $quantity * (float) $conversion->conversion_factor;
    }

    public function hasConversion(
        int $fromUnitId,
        int $toUnitId
    ): bool {
        if ($fromUnitId === $toUnitId) {
            return Unit::query()
                ->whereKey($fromUnitId)
                ->where('is_active', true)
                ->exists();
        }

        $conversion = $this->conversionRepository
            ->findByUnitPair($fromUnitId, $toUnitId);

        if (!$conversion) {
            return false;
        }

        return $conversion->fromUnit !== null
            && $conversion->toUnit !== null
            && $conversion->fromUnit->is_active
            && $conversion->toUnit->is_active
            && $conversion->fromUnit->unit_type === $conversion->toUnit->unit_type;
    }
}
