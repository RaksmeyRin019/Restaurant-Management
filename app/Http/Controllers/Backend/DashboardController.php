<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
     public function index(): View
    {
        $user = auth()->user();

        $orderQuery = $this->applyOrderScope(
            Order::query(),
            $user
        );

        $totalOrders = (clone $orderQuery)->count();

        $todayOrders = (clone $orderQuery)
            ->whereDate('ordered_at', today())
            ->count();

        $recentOrders = (clone $orderQuery)
            ->with(['branch', 'restaurantTable'])
            ->latest('ordered_at')
            ->take(8)
            ->get();

        $productQuery = Product::query();

        if (!$user->hasRole('super_admin')) {
            if ($user->hasRole('restaurant_admin')) {
                $productQuery->where(
                    'restaurant_id',
                    $user->restaurant_id
                );
            } else {
                $productQuery->where(
                    'restaurant_id',
                    $user->restaurant_id
                );
            }
        }

        $totalProducts = $productQuery->count();

        $tableQuery = RestaurantTable::query();

        if (!$user->hasRole('super_admin')) {
            if ($user->hasRole('restaurant_admin')) {
                $tableQuery->whereHas('branch', function ($query) use ($user) {
                    $query->where('restaurant_id', $user->restaurant_id);
                });
            } else {
                $branchIds = $user->branches()
                    ->wherePivot('status', 'active')
                    ->pluck('branches.id');

                $tableQuery->whereIn('branch_id', $branchIds);
            }
        }

        $totalTables = (clone $tableQuery)->count();

        $activeTables = (clone $tableQuery)
            ->where('is_active', true)
            ->count();

        $revenueByCurrency = Payment::query()
            ->where('is_verified', true)
            ->whereHas('order', function ($query) use ($user) {
                $this->applyOrderScope($query, $user);
            })
            ->selectRaw('currency, SUM(paid_amount) as total')
            ->groupBy('currency')
            ->get();

        $usdRevenue = $revenueByCurrency
            ->firstWhere('currency', 'USD')
            ->total ?? 0;

        $khrRevenue = $revenueByCurrency
            ->firstWhere('currency', 'KHR')
            ->total ?? 0;

        return view('backend.dashboard.index', compact(
            'totalOrders',
            'todayOrders',
            'totalProducts',
            'totalTables',
            'activeTables',
            'usdRevenue',
            'khrRevenue',
            'recentOrders',
            'revenueByCurrency'
        ));
    }

    private function applyOrderScope(Builder $query,User $user): Builder {
        if ($user->hasRole('super_admin')) {
            return $query;
        }

        if ($user->hasRole('restaurant_admin')) {
            return $query->where(
                'restaurant_id',
                $user->restaurant_id
            );
        }

        $branchIds = $user->branches()
            ->wherePivot('status', 'active')
            ->pluck('branches.id');

        return $query->whereIn('branch_id', $branchIds);
    }
}
