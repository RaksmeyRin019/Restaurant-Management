<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderFilterRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderDraftRequest;
use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Category;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\Warehouse;
use App\Services\Interfaces\OrderServiceInterface;
use App\Services\Interfaces\PaymentServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderServiceInterface $orderService,
        private readonly PaymentServiceInterface $paymentService
    ) {}

    private function restaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            if (!$restaurantId) {
                throw ValidationException::withMessages([
                    'restaurant' => 'Please select a restaurant first.',
                ]);
            }

            $restaurant = Restaurant::query()
                ->whereKey($restaurantId)
                ->where('status', 'active')
                ->first();

            if (!$restaurant) {
                throw ValidationException::withMessages([
                    'restaurant' => 'The selected restaurant is unavailable.',
                ]);
            }

            return (int) $restaurant->id;
        }

        if (!$user->restaurant_id) {
            abort(403, 'Restaurant access is not configured.');
        }

        return (int) $user->restaurant_id;
    }

    private function branchIds(int $restaurantId): ?array
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin') || $user->hasRole('restaurant_admin')) {
            return null;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            return $user->branches()
                ->where('branches.restaurant_id', $restaurantId)
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->pluck('branches.id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        abort(403, 'You are not authorized to access orders.');
    }

    private function authorizeBranch(
        int $restaurantId,
        int $branchId
    ): Branch {
        $branch = Branch::query()
            ->whereKey($branchId)
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->firstOrFail();

        if (!auth()->user()->hasRole('super_admin')) {
            $allowedBranchIds = $this->branchIds($restaurantId);

            if (
                $allowedBranchIds !== null
                && !in_array($branchId, $allowedBranchIds, true)
            ) {
                abort(403, 'You cannot access this branch.');
            }
        }

        return $branch;
    }

    public function index(OrderFilterRequest $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds($restaurantId);

        $orders = $this->orderService->getOrders(
            $restaurantId,
            $request->validated(),
            $branchIds,
            (int) ($request->validated('per_page') ?? 15)
        );

        $branches = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('id', $branchIds)
            )
            ->orderBy('name')
            ->get();

        return view('backend.orders.index', compact(
            'orders',
            'branches'
        ));
    }

    
    public function create(): View
    {
        Gate::authorize('create', Order::class);

        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds($restaurantId);

        // Accessible active branches
        $branches = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('id', $branchIds)
            )
            ->orderBy('name')
            ->get();

        // Active categories
        $categories = Category::query()
            ->where('restaurant_id', $restaurantId)
            ->orderBy('name')
            ->get();

        // Active tables belonging to accessible branches
        $tables = RestaurantTable::query()
            ->with('branch:id,name')
            ->whereHas('branch', function ($query) use ($restaurantId, $branchIds) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active')
                    ->when(
                        $branchIds !== null,
                        fn ($q) => $q->whereIn('id', $branchIds)
                    );
            })
            ->where('is_active', true)
            ->where('status', 'active')
            ->orderBy('table_number')
            ->get();

        // Active warehouses belonging to accessible branches
        $warehouses = Warehouse::query()
            ->with('branch:id,name')
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($restaurantId, $branchIds) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active')
                    ->when(
                        $branchIds !== null,
                        fn ($q) => $q->whereIn('id', $branchIds)
                    );
            })
            ->orderBy('name')
            ->get();

        // Restaurant default currency
        $restaurant = Restaurant::query()
            ->whereKey($restaurantId)
            ->firstOrFail();

        $currency = $restaurant->default_currency;

        return view('backend.orders.create', compact(
            'branches',
            'categories',
            'tables',
            'warehouses',
            'currency'
        ));
    }

    public function store(StoreOrderRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('create', Order::class);

        $restaurantId = $this->restaurantId();

        $data = $request->validated();

        $branch = $this->authorizeBranch(
            $restaurantId,
            (int) $data['branch_id']
        );

        Gate::authorize('createForRestaurant', [
            Order::class,
            $restaurantId,
        ]);

        $action = $data['action'] ?? 'draft';

        $order = DB::transaction(function () use (
            $restaurantId,
            $data,
            $action
        ) {
            // Step 1: Create the order draft.
            $order = $this->orderService->createDraft(
                $restaurantId,
                $data,
                $data['items']
            );

            // Step 2: Submit to kitchen when requested.
            if ($action === 'submit') {
                $order = $this->orderService->submitToKitchen(
                    $restaurantId,
                    $order->id,
                    (int) $data['warehouse_id']
                );
            }

            return $order;
        });

        $redirectUrl = route('admin.orders.show', $order->id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $action === 'submit'
                    ? 'Order submitted to kitchen successfully.'
                    : 'Order draft created successfully.',
                'order_id' => $order->id,
                'status' => $order->status,
                'redirect' => $redirectUrl,
            ], 201);
        }

        return redirect()
            ->route('admin.orders.show', $order->id)
            ->with(
                'success',
                $action === 'submit'
                    ? 'Order submitted to kitchen successfully.'
                    : 'Order draft created successfully.'
            );
    }


    public function products(Request $request)
    {
        Gate::authorize('create', Order::class);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $restaurantId = $this->restaurantId();

        $branch = $this->authorizeBranch(
            $restaurantId,
            (int) $validated['branch_id']
        );

        $branchProducts = BranchProduct::query()
            ->with([
                'product.category',
                'product.addOns' => function ($query) {
                    $query->where('add_ons.status', 'active');
                },
                'variation',
            ])
            ->where('branch_id', $branch->id)
            ->where('is_available', true)
            ->where('is_visible', true)
            ->whereHas('product', function ($query) use ($restaurantId, $validated) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active')
                    ->when(
                        !empty($validated['category_id']),
                        fn ($q) => $q->where(
                            'category_id',
                            $validated['category_id']
                        )
                    )
                    ->when(
                        !empty($validated['search']),
                        fn ($q) => $q->where(
                            'name',
                            'like',
                            '%' . $validated['search'] . '%'
                        )
                    );
            })
            ->where(function ($query) {
                $query->whereNull('variation_id')
                    ->orWhereHas('variation', function ($variationQuery) {
                        $variationQuery->where('status', 'active');
                    });
            })
            ->orderBy('id')
            ->get();

        $products = $branchProducts->map(function ($branchProduct) {
            $product = $branchProduct->product;
            $variation = $branchProduct->variation;

            return [
                'branch_product_id' => $branchProduct->id,
                'product_id' => $product->id,
                'variation_id' => $variation?->id,
                'name' => $product->name,
                'variation_name' => $variation?->name,
                'sku' => $variation?->sku ?? $product->sku,
                'category_id' => $product->category_id,
                'category_name' => $product->category?->name,
                'image' => $product->image,
                'selling_price' => (float) $branchProduct->selling_price,
                'add_ons' => $product->addOns->map(function ($addOn) {
                    return [
                        'id' => $addOn->id,
                        'name' => $addOn->name,
                        'price' => (float) $addOn->price,
                        'is_required' => (bool) $addOn->pivot->is_required,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'products' => $products,
        ]);
    }


    public function show(int $order): View
    {
        $restaurantId = $this->restaurantId();

        $order = $this->orderService->getOrder(
            $restaurantId,
            $order
        );

        Gate::authorize('view', $order);

        $paymentSummary = $this->paymentService->getOrderPaymentSummary(
            $restaurantId,
            $order->id
        );

        $payments = $this->paymentService->getPaymentsByOrder(
            $restaurantId,
            $order->id
        );

        return view('backend.orders.show', compact(
            'order',
            'paymentSummary',
            'payments'
        ));
    }

    public function edit(int $order): View
    {
        $restaurantId = $this->restaurantId();

        $order = $this->orderService->getOrder(
            $restaurantId,
            $order
        );

        Gate::authorize('update', $order);

        $branchIds = $this->branchIds($restaurantId);

        $branches = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('id', $branchIds)
            )
            ->orderBy('name')
            ->get();

        $categories = \App\Models\Category::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $tables = \App\Models\RestaurantTable::query()
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use (
                $restaurantId,
                $branchIds
            ) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active')
                    ->when(
                        $branchIds !== null,
                        fn ($q) => $q->whereIn('id', $branchIds)
                    );
            })
            ->orderBy('table_number')
            ->get();

        $warehouses = \App\Models\Warehouse::query()
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use (
                $restaurantId,
                $branchIds
            ) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active')
                    ->when(
                        $branchIds !== null,
                        fn ($q) => $q->whereIn('id', $branchIds)
                    );
            })
            ->orderBy('name')
            ->get();

        $restaurant = \App\Models\Restaurant::query()
            ->findOrFail($restaurantId);

        $currency = $restaurant->default_currency ?? 'USD';

        return view('backend.orders.edit', compact(
            'order',
            'branches',
            'categories',
            'tables',
            'warehouses',
            'currency'
        ));
    }


    public function update(
        UpdateOrderDraftRequest $request,
        int $order
    ): RedirectResponse {
        $restaurantId = $this->restaurantId();

        $existingOrder = $this->orderService->getOrder(
            $restaurantId,
            $order
        );

        Gate::authorize('update', $existingOrder);

        $data = $request->validated();

        $this->authorizeBranch(
            $restaurantId,
            (int) $data['branch_id']
        );

        $updatedOrder = $this->orderService->updateDraft(
            $restaurantId,
            $order,
            $data,
            $data['items']
        );

        return redirect()
            ->route('admin.orders.show', $updatedOrder->id)
            ->with('success', 'Order draft updated successfully.');
    }

    public function destroy(int $order): RedirectResponse
    {
        $restaurantId = $this->restaurantId();

        $existingOrder = $this->orderService->getOrder(
            $restaurantId,
            $order
        );

        Gate::authorize('delete', $existingOrder);

        $this->orderService->deleteDraft(
            $restaurantId,
            $order
        );

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'Order draft deleted successfully.');
    }

    public function submitToKitchen(Request $request, int $order): RedirectResponse
    {
        $restaurantId = $this->restaurantId();

        $existingOrder = $this->orderService->getOrder(
            $restaurantId,
            $order
        );

        Gate::authorize('submitToKitchen', $existingOrder);

        $validated = $request->validate([
            'warehouse_id' => [
                'required',
                'integer',
                'exists:warehouses,id',
            ],
        ]);

        Warehouse::query()
            ->whereKey($validated['warehouse_id'])
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($existingOrder, $restaurantId) {
                $query->where('id', $existingOrder->branch_id)
                    ->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->firstOrFail();

        $this->orderService->submitToKitchen(
            $restaurantId,
            $order,
            (int) $validated['warehouse_id']
        );

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Order submitted to kitchen successfully.');
    }

    public function cancel(Request $request, int $order): RedirectResponse
    {
        $restaurantId = $this->restaurantId();

        $existingOrder = $this->orderService->getOrder(
            $restaurantId,
            $order
        );

        Gate::authorize('cancel', $existingOrder);

        $validated = $request->validate([
            'reason' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $this->orderService->cancelOrder(
            $restaurantId,
            $order,
            $validated['reason'] ?? null
        );

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Order cancelled successfully.');
    }
}
