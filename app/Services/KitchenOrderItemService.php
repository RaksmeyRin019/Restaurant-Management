<?php

namespace App\Services;

use App\Models\KitchenOrderItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Repositories\Interfaces\KitchenOrderItemRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Services\Interfaces\KitchenOrderItemServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KitchenOrderItemService implements KitchenOrderItemServiceInterface
{
    public function __construct(
        protected KitchenOrderItemRepositoryInterface $kitchenRepository,
        protected OrderRepositoryInterface $orderRepository
    ) {}

    public function getKitchenItems(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 20
    ): LengthAwarePaginator {
        return $this->kitchenRepository->paginate(
            $restaurantId,
            $filters,
            $branchIds,
            $perPage
        );
    }

    public function getKitchenItem(
        int $restaurantId,
        int $kitchenItemId,
        ?array $branchIds = null
    ): KitchenOrderItem {
        $item = $this->kitchenRepository->findById(
            $restaurantId,
            $kitchenItemId,
            $branchIds
        );

        if (!$item) {
            throw (new ModelNotFoundException())
                ->setModel(KitchenOrderItem::class, [$kitchenItemId]);
        }

        return $item;
    }

    /*
    |--------------------------------------------------------------------------
    | Update Kitchen Status
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        int $restaurantId,
        int $kitchenItemId,
        string $status,
        ?array $branchIds = null
    ): KitchenOrderItem {
        $allowedStatuses = [
            'pending',
            'preparing',
            'ready',
            'served',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid kitchen status.',
            ]);
        }

        return DB::transaction(function () use (
            $restaurantId,
            $kitchenItemId,
            $status,
            $branchIds
        ) {
            [$order, $kitchenItem] = $this->lockKitchenItem(
                $restaurantId,
                $kitchenItemId,
                $branchIds
            );

            $currentStatus = $kitchenItem->status;

            $transitions = [
                'pending' => 'preparing',
                'preparing' => 'ready',
                'ready' => 'served',
            ];

            if (
                !isset($transitions[$currentStatus])
                || $transitions[$currentStatus] !== $status
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                        "The kitchen item cannot move from {$currentStatus} to {$status}.",
                ]);
            }

            $timestamp = now();

            $data = [
                'status' => $status,
            ];

            if ($status === 'preparing') {
                $data['started_at'] = $timestamp;
            }

            if ($status === 'ready') {
                $data['ready_at'] = $timestamp;
            }

            if ($status === 'served') {
                $data['served_at'] = $timestamp;
            }

            $this->kitchenRepository->update(
                $kitchenItem,
                $data
            );

            $orderItem = $kitchenItem->orderItem;

            $orderItem->update([
                'status' => $status,
            ]);

            $this->synchronizeOrderStatus($order);

            return $this->getKitchenItem(
                $restaurantId,
                $kitchenItemId,
                $branchIds
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Assign Kitchen Staff
    |--------------------------------------------------------------------------
    */

    public function assignStaff(
        int $restaurantId,
        int $kitchenItemId,
        ?int $userId,
        ?array $branchIds = null
    ): KitchenOrderItem {
        return DB::transaction(function () use (
            $restaurantId,
            $kitchenItemId,
            $userId,
            $branchIds
        ) {
            [$order, $kitchenItem] = $this->lockKitchenItem(
                $restaurantId,
                $kitchenItemId,
                $branchIds
            );

            if ($userId !== null) {
                $user = User::query()
                    ->whereKey($userId)
                    ->where('restaurant_id', $restaurantId)
                    ->first();

                if (!$user) {
                    throw ValidationException::withMessages([
                        'assigned_to' =>
                            'The selected staff member does not belong to this restaurant.',
                    ]);
                }

                $hasBranchAccess = DB::table('user_branches')
                    ->where('user_id', $user->id)
                    ->where('branch_id', $order->branch_id)
                    ->where('status', 'active')
                    ->exists();

                if (!$hasBranchAccess) {
                    throw ValidationException::withMessages([
                        'assigned_to' =>
                            'The selected staff member is not assigned to this branch.',
                    ]);
                }
            }

            $this->kitchenRepository->update(
                $kitchenItem,
                ['assigned_to' => $userId]
            );

            return $this->getKitchenItem(
                $restaurantId,
                $kitchenItemId,
                $branchIds
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update Priority
    |--------------------------------------------------------------------------
    */

    public function updatePriority(
        int $restaurantId,
        int $kitchenItemId,
        int $priority,
        ?array $branchIds = null
    ): KitchenOrderItem {
        if ($priority < 0 || $priority > 100) {
            throw ValidationException::withMessages([
                'priority' =>
                    'Priority must be between 0 and 100.',
            ]);
        }

        return DB::transaction(function () use (
            $restaurantId,
            $kitchenItemId,
            $priority,
            $branchIds
        ) {
            [, $kitchenItem] = $this->lockKitchenItem(
                $restaurantId,
                $kitchenItemId,
                $branchIds
            );

            if (in_array($kitchenItem->status, ['served', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'priority' =>
                        'Priority cannot be changed for completed or cancelled kitchen items.',
                ]);
            }

            $this->kitchenRepository->update(
                $kitchenItem,
                ['priority' => $priority]
            );

            return $this->getKitchenItem(
                $restaurantId,
                $kitchenItemId,
                $branchIds
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update Kitchen Notes
    |--------------------------------------------------------------------------
    */

    public function updateNotes(
        int $restaurantId,
        int $kitchenItemId,
        ?string $notes,
        ?array $branchIds = null
    ): KitchenOrderItem {
        if ($notes !== null && mb_strlen($notes) > 5000) {
            throw ValidationException::withMessages([
                'kitchen_notes' =>
                    'Kitchen notes cannot exceed 5000 characters.',
            ]);
        }

        return DB::transaction(function () use (
            $restaurantId,
            $kitchenItemId,
            $notes,
            $branchIds
        ) {
            [, $kitchenItem] = $this->lockKitchenItem(
                $restaurantId,
                $kitchenItemId,
                $branchIds
            );

            if (in_array($kitchenItem->status, ['served', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'kitchen_notes' =>
                        'Notes cannot be changed for completed or cancelled kitchen items.',
                ]);
            }

            $this->kitchenRepository->update(
                $kitchenItem,
                [
                    'kitchen_notes' => $notes !== null
                        ? trim($notes)
                        : null,
                ]
            );

            return $this->getKitchenItem(
                $restaurantId,
                $kitchenItemId,
                $branchIds
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Lock Parent Order and Kitchen Item
    |--------------------------------------------------------------------------
    |
    | Lock order first, then kitchen item.
    | This follows the same lock order used by order cancellation.
    */

    protected function lockKitchenItem(
        int $restaurantId,
        int $kitchenItemId,
        ?array $branchIds
    ): array {
        $existingItem = $this->kitchenRepository->findById(
            $restaurantId,
            $kitchenItemId,
            $branchIds
        );

        if (!$existingItem) {
            throw (new ModelNotFoundException())
                ->setModel(KitchenOrderItem::class, [$kitchenItemId]);
        }

        $orderId = (int) $existingItem->orderItem->order_id;

        $order = $this->orderRepository->findByIdForUpdate(
            $restaurantId,
            $orderId
        );

        if (!$order || !$this->hasBranchAccess($order, $branchIds)) {
            throw (new ModelNotFoundException())
                ->setModel(Order::class, [$orderId]);
        }

        if (in_array($order->status, ['cancelled', 'completed'], true)) {
            throw ValidationException::withMessages([
                'order' =>
                    'Kitchen items cannot be changed for cancelled or completed orders.',
            ]);
        }

        $kitchenItem = $this->kitchenRepository->findByIdForUpdate(
            $restaurantId,
            $kitchenItemId,
            $branchIds
        );

        if (
            !$kitchenItem
            || (int) $kitchenItem->orderItem->order_id !== (int) $order->id
        ) {
            throw (new ModelNotFoundException())
                ->setModel(KitchenOrderItem::class, [$kitchenItemId]);
        }

        return [$order, $kitchenItem];
    }

    protected function hasBranchAccess(
        Order $order,
        ?array $branchIds
    ): bool {
        if ($branchIds === null) {
            return true;
        }

        return in_array(
            (int) $order->branch_id,
            array_map('intval', $branchIds),
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Synchronize Parent Order Status
    |--------------------------------------------------------------------------
    */

    protected function synchronizeOrderStatus(Order $order): void
    {
        $items = $order->items()
            ->with('kitchenItems')
            ->get();

        $kitchenItems = $items->flatMap(
            fn ($item) => $item->kitchenItems
        );

        if ($kitchenItems->isEmpty()) {
            return;
        }

        $statuses = $kitchenItems->pluck('status');

        if ($statuses->every(fn ($status) => $status === 'served')) {
            $order->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return;
        }

        if ($statuses->every(
            fn ($status) => in_array($status, ['ready', 'served'], true)
        )) {
            $order->update([
                'status' => 'ready',
            ]);

            return;
        }

        if ($statuses->contains('preparing')) {
            $order->update([
                'status' => 'preparing',
                'completed_at' => null,
            ]);

            return;
        }

        $order->update([
            'status' => 'pending',
            'completed_at' => null,
        ]);
    }
}
