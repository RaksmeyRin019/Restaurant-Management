<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Category;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        abort_if(!$restaurant, 404, 'Restaurant not found.');

        $branches = Branch::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $categories = Category::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Preserve QR table branch when a customer has joined a session.
        $tableId = $request->session()->get('public_table_id');
        $sessionId = $request->session()->get('public_table_session_id');

        if ($tableId || $sessionId) {
            if (!$tableId || !$sessionId) {
                $request->session()->forget([
                    'public_table_id',
                    'public_table_session_id',
                    'public_branch_id',
                ]);

                abort(404, 'Invalid QR ordering session.');
            }

            $table = \App\Models\RestaurantTable::query()
                ->where('id', $tableId)
                ->where('is_active', true)
                ->whereHas('branch', function ($query) use ($restaurant) {
                    $query->where('restaurant_id', $restaurant->id)
                        ->where('status', 'active');
                })
                ->first();

            $tableSession = \App\Models\TableSession::query()
                ->where('id', $sessionId)
                ->where('restaurant_table_id', $tableId)
                ->where('status', 'active')
                ->first();

            if (!$table || !$tableSession) {
                $request->session()->forget([
                    'public_table_id',
                    'public_table_session_id',
                    'public_branch_id',
                ]);

                abort(404, 'The QR table session is no longer active.');
            }

            $selectedBranch = $branches->firstWhere(
                'id',
                $table->branch_id
            );

            abort_if(!$selectedBranch, 404, 'Branch not available.');

            $request->session()->put(
                'public_branch_id',
                $selectedBranch->id
            );
        } else {
            // Normal website branch selection.
            $selectedBranchId = $request->session()->get(
                'public_branch_id'
            );

            $selectedBranch = $branches->firstWhere(
                'id',
                $selectedBranchId
            );

            if (!$selectedBranch) {
                $selectedBranch = $branches->first();

                if ($selectedBranch) {
                    $request->session()->put(
                        'public_branch_id',
                        $selectedBranch->id
                    );
                } else {
                    $request->session()->forget('public_branch_id');
                }
            }
        }

        $featuredProducts = collect();

        if ($selectedBranch) {
            $featuredProducts = BranchProduct::query()
                ->with([
                    'product.category',
                    'variation',
                ])
                ->where('branch_id', $selectedBranch->id)
                ->whereHas('branch', function ($query) use ($restaurant) {
                    $query->where('restaurant_id', $restaurant->id)
                        ->where('status', 'active');
                })
                ->where('is_available', true)
                ->where('is_visible', true)
                ->whereHas('product', function ($query) use ($restaurant) {
                    $query->where('restaurant_id', $restaurant->id)
                        ->where('status', 'active')
                        ->where(function ($categoryQuery) {
                            $categoryQuery
                                ->whereNull('category_id')
                                ->orWhereHas('category', function ($category) {
                                    $category->where('is_active', true);
                                });
                        });
                })
                ->where(function ($query) {
                    $query->whereNull('variation_id')
                        ->orWhereHas('variation', function ($variation) {
                            $variation->where('status', 'active');
                        });
                })
                ->latest('id')
                ->take(8)
                ->get();
        }

        return view('frontend.home.index', [
            'restaurant' => $restaurant,
            'branches' => $branches,
            'categories' => $categories,
            'selectedBranch' => $selectedBranch,
            'featuredProducts' => $featuredProducts,
        ]);
    }

    /**
     * Select the customer's public-facing branch.
     */
    public function selectBranch(Request $request)
    {
        $restaurant = $request->attributes->get('currentRestaurant');

        abort_if(!$restaurant, 404, 'Restaurant not found.');

        // QR customers cannot change the branch of their table session.
        if (
            $request->session()->has('public_table_id') ||
            $request->session()->has('public_table_session_id')
        ) {
            return redirect()
                ->route('frontend.menu.index')
                ->with('error', 'You cannot change branch while ordering from a QR table.');
        }

        $validated = $request->validate([
            'branch_id' => ['required', 'integer'],
        ]);

        $branch = Branch::query()
            ->where('id', $validated['branch_id'])
            ->where('restaurant_id', $restaurant->id)
            ->where('status', 'active')
            ->firstOrFail();

        $request->session()->put('public_branch_id', $branch->id);

        return redirect()
            ->route('frontend.home')
            ->with('success', 'Branch selected successfully.');
    }
}
