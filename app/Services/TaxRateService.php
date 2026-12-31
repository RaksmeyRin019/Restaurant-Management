<?php

namespace App\Services;

use App\Models\TaxRate;
use App\Models\User;
use App\Repositories\Interfaces\TaxRateRepositoryInterface;
use App\Services\Interfaces\TaxRateServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaxRateService implements TaxRateServiceInterface
{
    public function __construct(
        protected TaxRateRepositoryInterface $taxRateRepository
    ) {}

    public function getTaxRates(
        User $user,
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $this->authorizeRestaurant($user, $restaurantId);

        return $this->taxRateRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getTaxRate(
        User $user,
        int $restaurantId,
        int $id
    ): TaxRate {
        $this->authorizeRestaurant($user, $restaurantId);

        $taxRate = $this->taxRateRepository->findById(
            $restaurantId,
            $id
        );

        if (!$taxRate) {
            abort(404, 'Tax rate not found.');
        }

        return $taxRate;
    }

    public function createTaxRate(
        User $user,
        int $restaurantId,
        array $data
    ): TaxRate {
        $this->authorizeRestaurant($user, $restaurantId);
        $this->validateTaxData($data);

        return DB::transaction(function () use (
            $user,
            $restaurantId,
            $data
        ) {
            if ($this->taxRateRepository->codeExists(
                $restaurantId,
                $data['code']
            )) {
                throw ValidationException::withMessages([
                    'code' => 'This tax code already exists in this restaurant.',
                ]);
            }

            $data['restaurant_id'] = $restaurantId;
            $data['created_by'] = $user->id;

            return $this->taxRateRepository->create($data);
        });
    }

    public function updateTaxRate(
        User $user,
        int $restaurantId,
        int $id,
        array $data
    ): TaxRate {
        $this->authorizeRestaurant($user, $restaurantId);

        $this->validateTaxData($data);

        return DB::transaction(function () use (
            $user,
            $restaurantId,
            $id,
            $data
        ) {
            $taxRate = $this->getTaxRate(
                $user,
                $restaurantId,
                $id
            );

            if ($this->taxRateRepository->codeExists(
                $restaurantId,
                $data['code'],
                $taxRate->id
            )) {
                throw ValidationException::withMessages([
                    'code' => 'This tax code already exists in this restaurant.',
                ]);
            }

            return $this->taxRateRepository->update(
                $taxRate,
                $data
            );
        });
    }

    public function deleteTaxRate(
        User $user,
        int $restaurantId,
        int $id
    ): bool {
        $this->authorizeRestaurant($user, $restaurantId);

        return DB::transaction(function () use (
            $user,
            $restaurantId,
            $id
        ) {
            $taxRate = $this->getTaxRate(
                $user,
                $restaurantId,
                $id
            );

            if ($taxRate->branchTaxRates()->exists()) {
                throw ValidationException::withMessages([
                    'tax_rate' => 'This tax rate is assigned to one or more branches. Remove its branch assignments before deleting it.',
                ]);
            }

            return $this->taxRateRepository->delete($taxRate);
        });
    }

    private function authorizeRestaurant(
        User $user,
        int $restaurantId
    ): void {
        if (
            !$user->hasRole('super_admin') &&
            (int) $user->restaurant_id !== $restaurantId
        ) {
            abort(403, 'You cannot access this restaurant.');
        }
    }

    private function validateTaxData(array $data): void
    {
        $errors = [];

        $taxType = $data['tax_type'] ?? null;
        $calculation = $data['tax_calculation'] ?? null;
        $taxRate = $data['tax_rate'] ?? null;

        if (!in_array(
            $taxType,
            ['percentage', 'fixed'],
            true
        )) {
            $errors['tax_type'] = 'Tax type must be percentage or fixed.';
        }

        if (!in_array(
            $calculation,
            ['inclusive', 'exclusive'],
            true
        )) {
            $errors['tax_calculation'] = 'Tax calculation must be inclusive or exclusive.';
        }

        if (
            $taxRate === null ||
            !is_numeric($taxRate) ||
            !is_finite((float) $taxRate) ||
            (float) $taxRate < 0
        ) {
            $errors['tax_rate'] = 'Tax rate must be a non-negative number.';
        } elseif (
            $taxType === 'percentage' &&
            (float) $taxRate > 100
        ) {
            $errors['tax_rate'] = 'Percentage tax rate cannot exceed 100%.';
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }
}