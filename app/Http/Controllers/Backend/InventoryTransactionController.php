<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Restaurant;
use App\Services\Contracts\InventoryTransactionServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InventoryTransactionController extends Controller
{
    public function __construct(
        private readonly InventoryTransactionServiceInterface $transactionService
    ) {}

    public function index(Request $request)
    {
        $user = auth()->user();

        $restaurantId = $this->getRestaurantId();

        Gate::authorize('viewAny', InventoryTransaction::class);

        $filters = $request->only([
            'search',
            'warehouse_id',
            'inventory_item_id',
            'transaction_type',
            'date_from',
            'date_to',
        ]);

        // Restrict branch managers and staff to assigned active branches.
        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            $filters['branch_ids'] = $user->branches()
                ->where('branches.restaurant_id', $restaurantId)
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->pluck('branches.id')
                ->toArray();
        }

        $transactions = $this->transactionService->getTransactions(
            $restaurantId,
            $filters,
            15
        );

        return view('backend.inventory-transactions.index', compact(
            'transactions',
            'filters'
        ));
    }

    public function show(int $inventoryTransaction)
    {
        $restaurantId = $this->getRestaurantId();

        $transaction = $this->transactionService->getTransaction(
            $restaurantId,
            $inventoryTransaction
        );

        Gate::authorize('view', $transaction);

        return view('backend.inventory-transactions.show', compact(
            'transaction'
        ));
    }

    private function getRestaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            if (!$restaurantId) {
                throw new HttpException(
                    403,
                    'Please select a restaurant first.'
                );
            }

            $restaurant = Restaurant::query()
                ->where('status', 'active')
                ->findOrFail($restaurantId);

            return (int) $restaurant->id;
        }

        if (
            $user->hasAnyRole([
                'restaurant_admin',
                'branch_manager',
                'staff',
            ])
        ) {
            if (!$user->restaurant_id) {
                abort(403, 'Your account is not assigned to a restaurant.');
            }

            return (int) $user->restaurant_id;
        }

        abort(403, 'You are not authorized to access this resource.');
    }
}
