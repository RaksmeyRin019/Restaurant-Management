<?php

namespace App\Services;

use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Repositories\Contracts\TableSessionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TableSessionService
{
    public function __construct(
        protected TableSessionRepositoryInterface $tableSessionRepository
    ) {}

    public function paginate(
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->tableSessionRepository->paginate(
            $filters,
            $perPage
        );
    }

    public function findById(int $id): ?TableSession
    {
        return $this->tableSessionRepository->findById($id);
    }

    public function getByTable(int $restaurantTableId)
    {
        return $this->tableSessionRepository->getByTable(
            $restaurantTableId
        );
    }

    public function openSession(array $data, ?int $userId = null): TableSession
    {
        return DB::transaction(function () use ($data, $userId) {
            $table = RestaurantTable::query()
                ->whereKey($data['restaurant_table_id'])
                ->lockForUpdate()
                ->first();

            if (!$table) {
                throw ValidationException::withMessages([
                    'restaurant_table_id' => 'The selected table does not exist.',
                ]);
            }

            if (!$table->is_active) {
                throw ValidationException::withMessages([
                    'restaurant_table_id' => 'This table is inactive.',
                ]);
            }

            $activeSessionExists = TableSession::query()
                ->where('restaurant_table_id', $table->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->exists();

            if ($activeSessionExists || $table->status !== 'available') {
                throw ValidationException::withMessages([
                    'restaurant_table_id' =>
                        'This table is not available. Please select an available table.',
                ]);
            }

            if (
                isset($data['guest_count']) &&
                $data['guest_count'] > $table->capacity
            ) {
                throw ValidationException::withMessages([
                    'guest_count' => 'Guest count cannot exceed the table capacity.',
                ]);
            }

            $session = $this->tableSessionRepository->create([
                'restaurant_table_id' => $table->id,
                'session_number' => $this->generateSessionNumber(),
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'guest_count' => $data['guest_count'] ?? 1,
                'status' => 'active',
                'started_at' => now(),
                'opened_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);

            $table->update([
                'status' => 'occupied',
            ]);

            return $session->load([
                'restaurantTable.branch',
                'opener',
            ]);
        });
    }
        
    public function closeSession(
        int $sessionId,
        ?string $notes = null
    ): TableSession {
        // Get the table ID first so we can lock the table before the session.
        $existingSession = $this->tableSessionRepository->findById(
            $sessionId
        );

        if (!$existingSession) {
            throw ValidationException::withMessages([
                'session' => 'Table session not found.',
            ]);
        }

        return DB::transaction(function () use (
            $sessionId,
            $existingSession,
            $notes
        ) {
            $table = RestaurantTable::query()
                ->whereKey($existingSession->restaurant_table_id)
                ->lockForUpdate()
                ->first();

            $session = TableSession::query()
                ->whereKey($sessionId)
                ->lockForUpdate()
                ->first();

            if (!$table || !$session) {
                throw ValidationException::withMessages([
                    'session' => 'Table session or table not found.',
                ]);
            }

            if ($session->status !== 'active') {
                throw ValidationException::withMessages([
                    'session' => 'Only active sessions can be closed.',
                ]);
            }

            // Prevent closing while any order is not finalized.
            $unfinishedOrderExists = \App\Models\Order::query()
                ->where('table_session_id', $session->id)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->exists();

            if ($unfinishedOrderExists) {
                throw ValidationException::withMessages([
                    'session' =>
                        'This table session cannot be closed because it still has unfinished orders. Please complete or cancel all orders first.',
                ]);
            }

            $session->update([
                'status' => 'closed',
                'ended_at' => now(),
                'notes' => $notes ?? $session->notes,
            ]);

            $anotherActiveSessionExists = TableSession::query()
                ->where('restaurant_table_id', $table->id)
                ->where('status', 'active')
                ->where('id', '!=', $session->id)
                ->exists();

            if (!$anotherActiveSessionExists) {
                $table->update([
                    'status' => 'available',
                ]);
            }

            return $session->load([
                'restaurantTable.branch',
                'opener',
            ]);
        });
    }

    private function generateSessionNumber(): string
    {
        do {
            $number = 'TS-' . now()->format('Ymd') . '-'
                . Str::upper(Str::random(6));
        } while (
            TableSession::query()
                ->where('session_number', $number)
                ->exists()
        );

        return $number;
    }
}
