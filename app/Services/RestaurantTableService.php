<?php

namespace App\Services;

use App\Models\RestaurantTable;
use App\Repositories\Contracts\RestaurantTableRepositoryInterface;
use App\Services\Contracts\RestaurantTableServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RestaurantTableService implements RestaurantTableServiceInterface
{
    private const ALLOWED_STATUSES = [
        'available',
        'reserved',
        'maintenance',
    ];

    public function __construct(
        protected RestaurantTableRepositoryInterface $tableRepository
    ) {}

    public function getTables(
        int $restaurantId,
        ?array $branchIds = null,
        array $filters = []
    ): LengthAwarePaginator {
        return $this->tableRepository->paginate(
            $restaurantId,
            $branchIds,
            $filters
        );
    }

    public function getTable(
        int $restaurantId,
        int $tableId,
        ?array $branchIds = null
    ): RestaurantTable {
        $table = $this->tableRepository->findById(
            $restaurantId,
            $tableId,
            $branchIds
        );

        if (!$table) {
            throw new ModelNotFoundException(
                'Restaurant table not found.'
            );
        }

        return $table;
    }

    public function createTable(
        int $restaurantId,
        array $data
    ): RestaurantTable {
        return DB::transaction(function () use ($restaurantId, $data) {

            $branchId = (int) $data['branch_id'];

            if (!$this->tableRepository->branchBelongsToRestaurant(
                $restaurantId,
                $branchId
            )) {
                throw ValidationException::withMessages([
                    'branch_id' => 'The selected branch does not belong to this restaurant.',
                ]);
            }

            $tableNumber = trim($data['table_number']);

            if ($this->tableRepository->tableNumberExists(
                $branchId,
                $tableNumber
            )) {
                throw ValidationException::withMessages([
                    'table_number' => 'This table number already exists in the selected branch.',
                ]);
            }

            $status = $data['status'] ?? 'available';

            if (!in_array($status, self::ALLOWED_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid table status.',
                ]);
            }

            $data['table_number'] = $tableNumber;
            $data['status'] = $status;
            $data['qr_token'] = $this->generateUniqueQrToken();

            return $this->tableRepository->create($data);
        });
    }

    public function updateTable(
        int $restaurantId,
        int $tableId,
        array $data
    ): RestaurantTable {
        return DB::transaction(function () use (
            $restaurantId,
            $tableId,
            $data
        ) {
            $table = $this->tableRepository->findByIdForUpdate(
                $restaurantId,
                $tableId
            );

            if (!$table) {
                throw new ModelNotFoundException(
                    'Restaurant table not found.'
                );
            }

            if (isset($data['branch_id'])) {
                $branchId = (int) $data['branch_id'];

                if (!$this->tableRepository->branchBelongsToRestaurant(
                    $restaurantId,
                    $branchId
                )) {
                    throw ValidationException::withMessages([
                        'branch_id' => 'The selected branch does not belong to this restaurant.',
                    ]);
                }

                if ($branchId !== (int) $table->branch_id) {
                    if ($table->sessions()->exists()) {
                        throw ValidationException::withMessages([
                            'branch_id' => 'Cannot move a table that has session history.',
                        ]);
                    }
                }
            }

            if (isset($data['table_number'])) {
                $tableNumber = trim($data['table_number']);

                if ($this->tableRepository->tableNumberExists(
                    (int) ($data['branch_id'] ?? $table->branch_id),
                    $tableNumber,
                    $table->id
                )) {
                    throw ValidationException::withMessages([
                        'table_number' => 'This table number already exists in the selected branch.',
                    ]);
                }

                $data['table_number'] = $tableNumber;
            }

            if (isset($data['status'])) {
                if (!in_array($data['status'], self::ALLOWED_STATUSES, true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Invalid table status.',
                    ]);
                }

                if (
                    $data['status'] !== 'available'
                    && $table->sessions()->where('status', 'active')->exists()
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'Cannot change the status while the table has an active session.',
                    ]);
                }
            }

            unset($data['qr_token']);

            return $this->tableRepository->update($table, $data);
        });
    }

    public function regenerateQrToken(
        int $restaurantId,
        int $tableId
    ): RestaurantTable {
        return DB::transaction(function () use (
            $restaurantId,
            $tableId
        ) {
            $table = $this->tableRepository->findByIdForUpdate(
                $restaurantId,
                $tableId
            );

            if (!$table) {
                throw new ModelNotFoundException(
                    'Restaurant table not found.'
                );
            }

            $token = $this->generateUniqueQrToken();

            return $this->tableRepository->update($table, [
                'qr_token' => $token,
            ]);
        });
    }

    public function deleteTable(
        int $restaurantId,
        int $tableId
    ): void {
        DB::transaction(function () use ($restaurantId, $tableId) {

            $table = $this->tableRepository->findByIdForUpdate(
                $restaurantId,
                $tableId
            );

            if (!$table) {
                throw new ModelNotFoundException(
                    'Restaurant table not found.'
                );
            }

            if ($table->sessions()->exists()) {
                throw ValidationException::withMessages([
                    'table' => 'Cannot delete a table that has session history.',
                ]);
            }

            $this->tableRepository->delete($table);
        });
    }

    private function generateUniqueQrToken(): string
    {
        do {
            $token = Str::random(64);

            $exists = RestaurantTable::query()
                ->where('qr_token', $token)
                ->exists();

        } while ($exists);

        return $token;
    }
}
