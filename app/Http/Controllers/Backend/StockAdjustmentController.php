<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockAdjustment\StockAdjustmentFilterRequest;
use App\Http\Requests\StockAdjustment\StoreStockAdjustmentRequest;
use App\Http\Requests\StockAdjustment\UpdateStockAdjustmentRequest;
use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\Restaurant;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use App\Services\Contracts\StockAdjustmentServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function __construct(
        private readonly StockAdjustmentServiceInterface $adjustmentService
    ) {}

    public function index(StockAdjustmentFilterRequest $request): View
    {
        Gate::authorize('viewAny', StockAdjustment::class);

        $restaurantId = $this->getRestaurantId();
        $filters = $request->validated();

        if ($this->isBranchRestrictedUser()) {
            $filters['branch_ids'] = $this->assignedBranchIds();
        }

        $adjustments = $this->adjustmentService->getAdjustments(
            $restaurantId,
            $filters,
            $filters['per_page'] ?? 10
        );

        $warehouses = Warehouse::query()
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->where('status', 'active')
            ->when(
                $this->isBranchRestrictedUser(),
                fn ($query) => $query->whereIn(
                    'branch_id',
                    $this->assignedBranchIds()
                )
            )
            ->orderBy('name')
            ->get();

        return view('backend.stock-adjustments.index', compact(
            'adjustments',
            'warehouses',
            'filters'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', StockAdjustment::class);

        $restaurantId = $this->getRestaurantId();

        $warehouses = $this->availableWarehouses($restaurantId);

        $inventoryItems = \App\Models\InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->with([
                'unit',
                'ingredient',
                'productVariation.product',
            ])
            ->orderBy('name')
            ->get();

        return view('backend.stock-adjustments.create', compact(
            'warehouses',
            'inventoryItems'
        ));
    }

    public function store(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', StockAdjustment::class);

        $adjustment = $this->adjustmentService->createAdjustment(
            $this->getRestaurantId(),
            $request->validated() + [
                'created_by' => auth()->id(),
            ]
        );

        return redirect()
            ->route('admin.stock-adjustments.show', $adjustment->id)
            ->with('success', 'Stock adjustment created successfully.');
    }

    public function show(int $adjustment): View
    {
        $adjustment = $this->adjustmentService->getAdjustment(
            $this->getRestaurantId(),
            $adjustment
        );

        Gate::authorize('view', $adjustment);

        return view('backend.stock-adjustments.show', compact('adjustment'));
    }

    public function edit(int $adjustment): View
    {
        $adjustment = $this->adjustmentService->getAdjustment(
            $this->getRestaurantId(),
            $adjustment
        );

        Gate::authorize('update', $adjustment);

        $restaurantId = $this->getRestaurantId();

        $warehouses = $this->availableWarehouses($restaurantId);

        $inventoryItems = \App\Models\InventoryItem::query()
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->with([
                'unit',
                'ingredient',
                'productVariation.product',
            ])
            ->orderBy('name')
            ->get();

        return view('backend.stock-adjustments.edit', compact(
            'adjustment',
            'warehouses',
            'inventoryItems'
        ));
    }

    public function update(
        UpdateStockAdjustmentRequest $request,
        int $adjustment
    ): RedirectResponse {
        $existing = $this->adjustmentService->getAdjustment(
            $this->getRestaurantId(),
            $adjustment
        );

        Gate::authorize('update', $existing);

        $this->adjustmentService->updateAdjustment(
            $this->getRestaurantId(),
            $adjustment,
            $request->validated()
        );

        return redirect()
            ->route('admin.stock-adjustments.show', $adjustment)
            ->with('success', 'Stock adjustment updated successfully.');
    }

    public function destroy(int $adjustment): RedirectResponse
    {
        $existing = $this->adjustmentService->getAdjustment(
            $this->getRestaurantId(),
            $adjustment
        );

        Gate::authorize('delete', $existing);

        $this->adjustmentService->deleteAdjustment(
            $this->getRestaurantId(),
            $adjustment
        );

        return redirect()
            ->route('admin.stock-adjustments.index')
            ->with('success', 'Stock adjustment deleted successfully.');
    }

    public function approve(int $adjustment): RedirectResponse
    {
        $existing = $this->adjustmentService->getAdjustment(
            $this->getRestaurantId(),
            $adjustment
        );

        Gate::authorize('approve', $existing);

        $this->adjustmentService->approveAdjustment(
            $this->getRestaurantId(),
            $adjustment
        );

        return redirect()
            ->route('admin.stock-adjustments.show', $adjustment)
            ->with('success', 'Stock adjustment approved successfully.');
    }

    private function getRestaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(
                ! $restaurantId ||
                ! Restaurant::query()
                    ->whereKey($restaurantId)
                    ->where('status', 'active')
                    ->exists(),
                403,
                'Please select an active restaurant first.'
            );

            return (int) $restaurantId;
        }

        abort_if(! $user->restaurant_id, 403, 'Restaurant not assigned.');

        return (int) $user->restaurant_id;
    }

    private function isBranchRestrictedUser(): bool
    {
        return auth()->user()->hasAnyRole(['branch_manager', 'staff']);
    }

    private function assignedBranchIds(): array
    {
        return auth()->user()
            ->branches()
            ->where('branches.status', 'active')
            ->wherePivot('status', 'active')
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function getItemStock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'integer'],
            'inventory_item_id' => ['required', 'integer'],
        ]);

        $restaurantId = $this->getRestaurantId();

        $warehouse = Warehouse::query()
            ->whereKey($validated['warehouse_id'])
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->firstOrFail();

        if ($this->isBranchRestrictedUser()) {
            abort_unless(
                in_array($warehouse->branch_id, $this->assignedBranchIds()),
                403,
                'You do not have access to this warehouse.'
            );
        }

        $inventoryItem = InventoryItem::query()
            ->whereKey($validated['inventory_item_id'])
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->firstOrFail();

        $stock = InventoryStock::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('inventory_item_id', $inventoryItem->id)
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'system_quantity' => (float) ($stock?->quantity ?? 0),
                'unit_cost' => (float) ($stock?->average_cost ?? 0),
                'unit' => $inventoryItem->unit?->abbreviation,
            ],
        ]);
    }

    private function availableWarehouses(int $restaurantId)
    {
        return Warehouse::query()
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->when(
                $this->isBranchRestrictedUser(),
                fn ($query) => $query->whereIn(
                    'branch_id',
                    $this->assignedBranchIds()
                )
            )
            ->orderBy('name')
            ->get();
    }
}
