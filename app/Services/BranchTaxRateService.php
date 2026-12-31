<?php

namespace App\Services;

use App\Http\Repositories\Interfaces\BranchTaxRateRepositoryInterface;
use App\Models\Branch;
use App\Models\BranchTaxRate;
use App\Models\User;
use App\Services\Interfaces\BranchTaxRateServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BranchTaxRateService implements BranchTaxRateServiceInterface
{
    public function __construct(
        protected BranchTaxRateRepositoryInterface $branchTaxRateRepository
    ) {}

    public function getAssignments(
        User $user,
        int $restaurantId,
        int $taxRateId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $this->authorizeRestaurant($user, $restaurantId);

        return $this->branchTaxRateRepository->paginateForTaxRate(
            $restaurantId,
            $taxRateId,
            $filters,
            $perPage
        );
    }

    public function getAssignment(
        User $user,
        int $restaurantId,
        int $id
    ): BranchTaxRate {
        $this->authorizeRestaurant($user, $restaurantId);

        $assignment = $this->branchTaxRateRepository->findById(
            $restaurantId,
            $id
        );

        if (!$assignment) {
            abort(404, 'Branch tax assignment not found.');
        }

        return $assignment;
    }

    public function createAssignment(
        User $user,
        int $restaurantId,
        array $data
    ): BranchTaxRate {
        $this->authorizeRestaurant($user, $restaurantId);

        return DB::transaction(function () use (
            $user,
            $restaurantId,
            $data
        ) {
            $branchId = (int) $data['branch_id'];
            $taxRateId = (int) $data['tax_rate_id'];

            // Lock branch to serialize assignment changes.
            $branch = Branch::query()
                ->where('restaurant_id', $restaurantId)
                ->where('status', 'active')
                ->whereKey($branchId)
                ->lockForUpdate()
                ->first();

            if (!$branch) {
                throw ValidationException::withMessages([
                    'branch_id' => 'The selected branch is invalid or inactive.',
                ]);
            }

            $taxRate = $this->branchTaxRateRepository->findTaxRate(
                $restaurantId,
                $taxRateId
            );

            if (!$taxRate) {
                throw ValidationException::withMessages([
                    'tax_rate_id' => 'The selected tax rate is invalid or inactive.',
                ]);
            }

            $existing = $this->branchTaxRateRepository
                ->findByBranchAndTaxRateForUpdate(
                    $branchId,
                    $taxRateId
                );

            if ($existing) {
                throw ValidationException::withMessages([
                    'tax_rate_id' => 'This tax rate is already assigned to the selected branch.',
                ]);
            }

            $isActive = (bool) ($data['is_active'] ?? true);
            $isDefault = (bool) ($data['is_default'] ?? false);

            if ($isDefault && !$isActive) {
                throw ValidationException::withMessages([
                    'is_default' => 'An inactive tax assignment cannot be the default.',
                ]);
            }

            if ($isDefault) {
                $this->branchTaxRateRepository->clearDefaultForBranch(
                    $branchId
                );
            }

            return $this->branchTaxRateRepository->create([
                'branch_id' => $branchId,
                'tax_rate_id' => $taxRateId,
                'is_active' => $isActive,
                'is_default' => $isDefault,
                'created_by' => $user->id,
            ]);
        });
    }

    public function updateAssignment(
        User $user,
        int $restaurantId,
        int $id,
        array $data
    ): BranchTaxRate {
        $this->authorizeRestaurant($user, $restaurantId);

        return DB::transaction(function () use (
            $restaurantId,
            $id,
            $data
        ) {
            $assignment = $this->branchTaxRateRepository->findById(
                $restaurantId,
                $id
            );

            if (!$assignment) {
                abort(404, 'Branch tax assignment not found.');
            }

            $branchId = (int) $assignment->branch_id;

            Branch::query()
                ->where('restaurant_id', $restaurantId)
                ->whereKey($branchId)
                ->lockForUpdate()
                ->firstOrFail();

            // Lock the assignment row.
            $lockedAssignment = $this->branchTaxRateRepository
                ->findByBranchAndTaxRateForUpdate(
                    $branchId,
                    (int) $assignment->tax_rate_id
                );

            if (!$lockedAssignment) {
                abort(404, 'Branch tax assignment not found.');
            }

            $isActive = (bool) (
                $data['is_active'] ?? $lockedAssignment->is_active
            );

            $isDefault = (bool) (
                $data['is_default'] ?? $lockedAssignment->is_default
            );

            // Prevent activating an assignment whose tax definition is inactive.
            if (
                $isActive &&
                !$lockedAssignment->taxRate?->is_active
            ) {
                throw ValidationException::withMessages([
                    'is_active' => 'This tax rate is inactive. Activate the tax rate before enabling its branch assignment.',
                ]);
            }

            if ($isDefault && !$isActive) {
                throw ValidationException::withMessages([
                    'is_default' => 'An inactive tax assignment cannot be the default.',
                ]);
            }

            if ($isDefault) {
                $this->branchTaxRateRepository->clearDefaultForBranch(
                    $branchId,
                    $lockedAssignment->id
                );
            }

            return $this->branchTaxRateRepository->update(
                $lockedAssignment,
                [
                    'is_active' => $isActive,
                    'is_default' => $isDefault,
                ]
            );
        });
    }

    public function deleteAssignment(
        User $user,
        int $restaurantId,
        int $id
    ): bool {
        $this->authorizeRestaurant($user, $restaurantId);

        return DB::transaction(function () use (
            $restaurantId,
            $id
        ) {
            $assignment = $this->branchTaxRateRepository->findById(
                $restaurantId,
                $id
            );

            if (!$assignment) {
                abort(404, 'Branch tax assignment not found.');
            }

            $branchId = (int) $assignment->branch_id;

            Branch::query()
                ->where('restaurant_id', $restaurantId)
                ->whereKey($branchId)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedAssignment = $this->branchTaxRateRepository
                ->findByBranchAndTaxRateForUpdate(
                    $branchId,
                    (int) $assignment->tax_rate_id
                );

            if (!$lockedAssignment) {
                abort(404, 'Branch tax assignment not found.');
            }

            return $this->branchTaxRateRepository->delete(
                $lockedAssignment
            );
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

    public function getActiveDefaultForBranch(int $branchId): ?\App\Models\BranchTaxRate {
        return $this->branchTaxRateRepository
            ->findActiveDefaultForBranch($branchId);
    }
}