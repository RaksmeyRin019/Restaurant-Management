<?php

namespace App\Services;

use App\Models\Supplier;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use App\Services\Contracts\SupplierServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierService implements SupplierServiceInterface
{
    public function __construct(
        private readonly SupplierRepositoryInterface $supplierRepository
    ) {}

    public function getSuppliers(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->supplierRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getSupplier(
        int $restaurantId,
        int $supplierId
    ): Supplier {
        return $this->supplierRepository->findById(
            $restaurantId,
            $supplierId
        );
    }

    public function createSupplier(
        int $restaurantId,
        array $data
    ): Supplier {
        $this->validatePaymentTerms($data);

        $supplierCode = trim($data['supplier_code'] ?? '');

        if ($supplierCode === '') {
            throw ValidationException::withMessages([
                'supplier_code' => 'Supplier code is required.',
            ]);
        }

        if ($this->supplierRepository->supplierCodeExists(
            $restaurantId,
            $supplierCode
        )) {
            throw ValidationException::withMessages([
                'supplier_code' => 'This supplier code is already in use.',
            ]);
        }

        $data['restaurant_id'] = $restaurantId;
        $data['supplier_code'] = $supplierCode;

        return DB::transaction(function () use ($data) {
            return $this->supplierRepository->create($data);
        });
    }

    public function updateSupplier(
        int $restaurantId,
        int $supplierId,
        array $data
    ): Supplier {
        $supplier = $this->supplierRepository->findById(
            $restaurantId,
            $supplierId
        );

        $this->validatePaymentTerms($data);

        if (array_key_exists('supplier_code', $data)) {
            $supplierCode = trim($data['supplier_code']);

            if ($supplierCode === '') {
                throw ValidationException::withMessages([
                    'supplier_code' => 'Supplier code is required.',
                ]);
            }

            if ($this->supplierRepository->supplierCodeExists(
                $restaurantId,
                $supplierCode,
                $supplier->id
            )) {
                throw ValidationException::withMessages([
                    'supplier_code' => 'This supplier code is already in use.',
                ]);
            }

            $data['supplier_code'] = $supplierCode;
        }

        // Never allow changing restaurant ownership through an update.
        unset($data['restaurant_id']);

        return DB::transaction(function () use ($supplier, $data) {
            return $this->supplierRepository->update($supplier, $data);
        });
    }

    public function deleteSupplier(
        int $restaurantId,
        int $supplierId
    ): bool {
        $supplier = $this->supplierRepository->findById(
            $restaurantId,
            $supplierId
        );

        if ($supplier->purchases()->exists()) {
            throw ValidationException::withMessages([
                'supplier' => 'This supplier cannot be deleted because purchase records are associated with it.',
            ]);
        }

        return DB::transaction(function () use ($supplier) {
            return $this->supplierRepository->delete($supplier);
        });
    }

    private function validatePaymentTerms(array $data): void
    {
        if (
            array_key_exists('payment_terms_days', $data) &&
            (
                !is_numeric($data['payment_terms_days']) ||
                (int) $data['payment_terms_days'] < 0
            )
        ) {
            throw ValidationException::withMessages([
                'payment_terms_days' => 'Payment terms cannot be negative.',
            ]);
        }
    }
}
