<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Category;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use Illuminate\Http\Request;

class MenuController extends Controller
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

        // Resolve QR ordering context first.
        $qrContext = $this->getQrContext(
            $request,
            $restaurant->id
        );

        if ($qrContext) {
            $qrTable = $qrContext['table'];
            $qrSession = $qrContext['session'];

            // QR customers must use the branch assigned to their table.
            $selectedBranch = $branches->firstWhere(
                'id',
                $qrTable->branch_id
            );

            abort_if(
                !$selectedBranch,
                404,
                'The table branch is unavailable.'
            );

            $request->session()->put(
                'public_branch_id',
                $selectedBranch->id
            );
        } else {
            $qrTable = null;
            $qrSession = null;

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

        $categories = Category::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Read search and category filters.
        $search = trim((string) $request->query('search', ''));

        $categoryId = $request->query('category');

        $selectedCategory = null;

        if ($categoryId !== null) {
            $selectedCategory = $categories->firstWhere(
                'id',
                (int) $categoryId
            );

            if (!$selectedCategory) {
                abort(404, 'Category not found.');
            }
        }

        $products = collect();

        if ($selectedBranch) {
            $query = BranchProduct::query()
                ->with([
                    'product.category',
                    'variation',
                ])
                ->where('branch_id', $selectedBranch->id)
                ->where('is_available', true)
                ->where('is_visible', true)
                ->whereHas('product', function ($productQuery) use (
                    $restaurant,
                    $search,
                    $selectedCategory
                ) {
                    $productQuery
                        ->where('restaurant_id', $restaurant->id)
                        ->where('status', 'active');

                    if ($search !== '') {
                        $productQuery->where(function ($searchQuery) use ($search) {
                            $searchQuery
                                ->where('name', 'like', '%' . $search . '%')
                                ->orWhere('description', 'like', '%' . $search . '%');
                        });
                    }

                    if ($selectedCategory) {
                        $productQuery->where(
                            'category_id',
                            $selectedCategory->id
                        );
                    }

                    $productQuery->where(function ($categoryQuery) {
                        $categoryQuery
                            ->whereNull('category_id')
                            ->orWhereHas('category', function ($category) {
                                $category->where('is_active', true);
                            });
                    });
                })
                ->where(function ($variationQuery) {
                    $variationQuery
                        ->whereNull('variation_id')
                        ->orWhereHas('variation', function ($variation) {
                            $variation->where('status', 'active');
                        });
                })
                ->latest('id');

            $products = $query->paginate(12)->withQueryString();
        }

        return view('frontend.menu.index', [
            'restaurant' => $restaurant,
            'branches' => $branches,
            'selectedBranch' => $selectedBranch,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'products' => $products,

            // QR ordering context.
            'isQrOrdering' => $qrContext !== null,
            'qrTable' => $qrTable,
            'qrSession' => $qrSession,
        ]);
    }

    private function getQrContext(
        Request $request,
        int $restaurantId
    ): ?array {
        $tableId = $request->session()->get('public_table_id');
        $sessionId = $request->session()->get(
            'public_table_session_id'
        );

        // Normal website menu.
        if (!$tableId && !$sessionId) {
            return null;
        }

        // Do not accept incomplete QR session information.
        if (!$tableId || !$sessionId) {
            $request->session()->forget([
                'public_table_id',
                'public_table_session_id',
            ]);

            abort(404, 'Invalid QR ordering session.');
        }

        $table = RestaurantTable::query()
            ->with('branch')
            ->where('id', $tableId)
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query
                    ->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->first();

        if (!$table || !$table->branch) {
            $request->session()->forget([
                'public_table_id',
                'public_table_session_id',
            ]);

            abort(404, 'The QR table is unavailable.');
        }

        $tableSession = TableSession::query()
            ->where('id', $sessionId)
            ->where('restaurant_table_id', $table->id)
            ->where('status', 'active')
            ->first();

        if (!$tableSession) {
            $request->session()->forget([
                'public_table_id',
                'public_table_session_id',
            ]);

            abort(404, 'The table session is no longer active.');
        }

        return [
            'table' => $table,
            'session' => $tableSession,
        ];
    }
}
