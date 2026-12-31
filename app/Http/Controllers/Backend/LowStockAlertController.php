<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\Warehouse;
use App\Services\Interfaces\LowStockAlertServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class LowStockAlertController extends Controller
{
    public function __construct(
        protected LowStockAlertServiceInterface $service
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('view-low-stock-alerts');

        $user = Auth::user();

        // Resolve restaurant context.
        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(!$restaurantId, 403, 'Please select a restaurant first.');

            $restaurantExists = Restaurant::query()
                ->whereKey($restaurantId)
                ->where('status', 'active')
                ->exists();

            abort_unless($restaurantExists, 403);
        } else {
            $restaurantId = $user->restaurant_id;
        }

        abort_if(!$restaurantId, 403);

        // Restrict branch managers and staff to assigned branches.
        $branchIds = null;

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            $branchIds = $user->branches()
                ->where('branches.restaurant_id', $restaurantId)
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->pluck('branches.id')
                ->toArray();
        }

        // Validate filters.
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'branch_id' => ['nullable', 'integer'],
            'warehouse_id' => ['nullable', 'integer'],
        ]);

        // Fetch alert data.
        $alerts = $this->service->getLowStockAlerts(
            (int) $restaurantId,
            $filters,
            $branchIds
        );

        $lowStockCount = $this->service->getLowStockCount(
            (int) $restaurantId,
            $branchIds
        );

        $outOfStockCount = $this->service->getOutOfStockCount(
            (int) $restaurantId,
            $branchIds
        );

        // Dropdown data.
        $branchesQuery = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active');

        if ($branchIds !== null) {
            $branchesQuery->whereIn('id', $branchIds);
        }

        $branches = $branchesQuery
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::query()
            ->with('branch')
            ->whereHas('branch', function ($query) use ($restaurantId, $branchIds) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');

                if ($branchIds !== null) {
                    $query->whereIn('id', $branchIds);
                }
            })
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('backend.low-stock-alerts.index', compact(
            'alerts',
            'lowStockCount',
            'outOfStockCount',
            'branches',
            'warehouses',
            'filters'
        ));
    }
}