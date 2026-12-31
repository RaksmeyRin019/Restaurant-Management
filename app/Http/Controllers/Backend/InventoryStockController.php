<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\InventoryStock;
use App\Models\Restaurant;
use App\Models\Warehouse;
use App\Services\Contracts\InventoryStockServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryStockController extends Controller
{
    public function __construct(
        private readonly InventoryStockServiceInterface $inventoryStockService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', InventoryStock::class);

        $user = auth()->user();
        $restaurantId = $this->getRestaurantId();

        $filters = $request->only([
            'search',
            'warehouse_id',
            'inventory_item_id',
            'stock_status',
        ]);

        // Restrict branch managers and staff to assigned branches.
        if (
            $user->hasAnyRole(['branch_manager', 'staff'])
        ) {
            $filters['branch_ids'] = $user->branches()
                ->wherePivot('status', 'active')
                ->where('branches.restaurant_id', $restaurantId)
                ->where('branches.status', 'active')
                ->pluck('branches.id')
                ->toArray();
        }

        $stocks = $this->inventoryStockService->getInventoryStocks(
            $restaurantId,
            $filters
        );

        $warehouses = Warehouse::query()
            ->whereHas('branch', function ($query) use ($restaurantId, $user) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');

                if ($user->hasAnyRole(['branch_manager', 'staff'])) {
                    $query->whereIn(
                        'branches.id',
                        $user->branches()
                            ->wherePivot('status', 'active')
                            ->where('branches.restaurant_id', $restaurantId)
                            ->where('branches.status', 'active')
                            ->select('branches.id')
                    );
                }
            })
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('backend.inventory-stocks.index', compact(
            'stocks',
            'warehouses',
            'filters'
        ));
    }

    public function show(int $inventoryStock): View
    {
        $restaurantId = $this->getRestaurantId();

        $stock = $this->inventoryStockService->getInventoryStock(
            $restaurantId,
            $inventoryStock
        );

        Gate::authorize('view', $stock);

        return view('backend.inventory-stocks.show', compact('stock'));
    }

    private function getRestaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            if (
                !$restaurantId ||
                !Restaurant::query()
                    ->where('status', 'active')
                    ->whereKey($restaurantId)
                    ->exists()
            ) {
                abort(
                    403,
                    'Please select an active restaurant before managing inventory stocks.'
                );
            }

            return (int) $restaurantId;
        }

        if (
            $user->hasAnyRole([
                'restaurant_admin',
                'branch_manager',
                'staff',
            ]) &&
            $user->restaurant_id
        ) {
            return (int) $user->restaurant_id;
        }

        abort(403, 'You are not authorized to access inventory stocks.');
    }
}
