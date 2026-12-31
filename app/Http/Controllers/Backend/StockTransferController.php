<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockTransfer\StockTransferFilterRequest;
use App\Http\Requests\StockTransfer\StockTransferMovementRequest;
use App\Http\Requests\StockTransfer\StoreStockTransferRequest;
use App\Http\Requests\StockTransfer\UpdateStockTransferRequest;
use App\Models\InventoryItem;
use App\Models\Restaurant;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Services\Contracts\StockTransferServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    public function __construct(
        protected StockTransferServiceInterface $transferService
    ) {}

    public function index(StockTransferFilterRequest $request): View
    {
        Gate::authorize('viewAny', StockTransfer::class);

        $restaurantId = $this->getRestaurantId();
        $filters = $request->validated();

        if ($this->isBranchRestrictedUser()) {
            $filters['branch_ids'] = $this->assignedBranchIds();
        }

        $transfers = $this->transferService->getTransfers(
            $restaurantId,
            $filters,
            (int) ($filters['per_page'] ?? 10)
        );

        return view('backend.stock-transfers.index', [
            'transfers' => $transfers,
            'filters' => $filters,
            'warehouses' => $this->availableWarehouses($restaurantId),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', StockTransfer::class);

        $restaurantId = $this->getRestaurantId();

        return view('backend.stock-transfers.create', [
            'warehouses' => $this->availableWarehouses($restaurantId),
            'inventoryItems' => $this->availableInventoryItems($restaurantId),
        ]);
    }

    public function store(
        StoreStockTransferRequest $request
    ): RedirectResponse {
        Gate::authorize('create', StockTransfer::class);

        $restaurantId = $this->getRestaurantId();
        $data = $request->validated();

        $this->authorizeWarehouseSelection(
            $restaurantId,
            (int) $data['from_warehouse_id'],
            (int) $data['to_warehouse_id']
        );

        $transfer = $this->transferService->createTransfer(
            $restaurantId,
            $data
        );

        return redirect()
            ->route('admin.stock-transfers.show', $transfer->id)
            ->with('success', 'Stock transfer created successfully.');
    }

    public function show(int $transfer): View
    {
        $restaurantId = $this->getRestaurantId();

        $stockTransfer = $this->transferService->getTransfer(
            $restaurantId,
            $transfer
        );

        Gate::authorize('view', $stockTransfer);

        return view('backend.stock-transfers.show', [
            'transfer' => $stockTransfer,
        ]);
    }

    public function edit(int $transfer): View
    {
        $restaurantId = $this->getRestaurantId();

        $stockTransfer = $this->transferService->getTransfer(
            $restaurantId,
            $transfer
        );

        Gate::authorize('update', $stockTransfer);

        return view('backend.stock-transfers.edit', [
            'transfer' => $stockTransfer,
            'warehouses' => $this->availableWarehouses($restaurantId),
            'inventoryItems' => $this->availableInventoryItems($restaurantId),
        ]);
    }

    public function update(
        UpdateStockTransferRequest $request,
        int $transfer
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $stockTransfer = $this->transferService->getTransfer(
            $restaurantId,
            $transfer
        );

        Gate::authorize('update', $stockTransfer);

        $data = $request->validated();

        $this->authorizeWarehouseSelection(
            $restaurantId,
            (int) $data['from_warehouse_id'],
            (int) $data['to_warehouse_id']
        );

        $this->transferService->updateTransfer(
            $restaurantId,
            $transfer,
            $data
        );

        return redirect()
            ->route('admin.stock-transfers.show', $transfer)
            ->with('success', 'Stock transfer updated successfully.');
    }

    public function destroy(int $transfer): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $stockTransfer = $this->transferService->getTransfer(
            $restaurantId,
            $transfer
        );

        Gate::authorize('delete', $stockTransfer);

        $this->transferService->deleteTransfer(
            $restaurantId,
            $transfer
        );

        return redirect()
            ->route('admin.stock-transfers.index')
            ->with('success', 'Stock transfer deleted successfully.');
    }

    public function dispatch(
        StockTransferMovementRequest $request,
        int $transfer
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $stockTransfer = $this->transferService->getTransfer(
            $restaurantId,
            $transfer
        );

        Gate::authorize('dispatch', $stockTransfer);

        $this->transferService->dispatchTransfer(
            $restaurantId,
            $transfer,
            $request->validated('items')
        );

        return redirect()
            ->route('admin.stock-transfers.show', $transfer)
            ->with('success', 'Stock transfer quantities dispatched successfully.');
    }

    public function receive(
        StockTransferMovementRequest $request,
        int $transfer
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $stockTransfer = $this->transferService->getTransfer(
            $restaurantId,
            $transfer
        );

        Gate::authorize('receive', $stockTransfer);

        $this->transferService->receiveTransfer(
            $restaurantId,
            $transfer,
            $request->validated('items')
        );

        return redirect()
            ->route('admin.stock-transfers.show', $transfer)
            ->with('success', 'Stock transfer quantities received successfully.');
    }

    /**
     * Get the current restaurant context.
     */
    protected function getRestaurantId(): int
    {
        $user = Auth::user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            if (!$restaurantId) {
                abort(403, 'Please select a restaurant first.');
            }

            $restaurant = Restaurant::query()
                ->whereKey($restaurantId)
                ->where('status', 'active')
                ->first();

            if (!$restaurant) {
                abort(403, 'The selected restaurant is unavailable.');
            }

            return (int) $restaurant->id;
        }

        if (!$user->restaurant_id) {
            abort(403, 'Your account is not assigned to a restaurant.');
        }

        return (int) $user->restaurant_id;
    }

    /**
     * Check whether the current user is restricted to assigned branches.
     */
    protected function isBranchRestrictedUser(): bool
    {
        return Auth::user()->hasAnyRole([
            'branch_manager',
            'staff',
        ]);
    }

    /**
     * Get active assigned branch IDs.
     */
    protected function assignedBranchIds(): array
    {
        return Auth::user()
            ->branches()
            ->wherePivot('status', 'active')
            ->where('branches.status', 'active')
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Get warehouses available in the selected restaurant context.
     */
    protected function availableWarehouses(int $restaurantId)
    {
        $query = Warehouse::query()
            ->with('branch')
            ->where('status', 'active')
            ->whereHas('branch', function ($branchQuery) use ($restaurantId) {
                $branchQuery
                    ->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            });

        if ($this->isBranchRestrictedUser()) {
            $query->whereIn(
                'branch_id',
                $this->assignedBranchIds()
            );
        }

        return $query
            ->orderBy('name')
            ->get();
    }

    /**
     * Get active inventory items belonging to the restaurant.
     */
    protected function availableInventoryItems(int $restaurantId)
    {
        return InventoryItem::query()
            ->with([
                'unit',
                'ingredient',
                'productVariation.product',
            ])
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Validate source and destination warehouse access.
     */
    protected function authorizeWarehouseSelection(
        int $restaurantId,
        int $fromWarehouseId,
        int $toWarehouseId
    ): void {
        $warehouses = Warehouse::query()
            ->with('branch')
            ->whereIn('id', [
                $fromWarehouseId,
                $toWarehouseId,
            ])
            ->where('status', 'active')
            ->whereHas('branch', function ($query) use ($restaurantId) {
                $query
                    ->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->get();

        if ($warehouses->count() !== 2) {
            abort(403, 'One or more selected warehouses are unavailable.');
        }

        if ($this->isBranchRestrictedUser()) {
            $assignedBranchIds = $this->assignedBranchIds();

            foreach ($warehouses as $warehouse) {
                if (!in_array(
                    (int) $warehouse->branch_id,
                    $assignedBranchIds,
                    true
                )) {
                    abort(403, 'You are not authorized to use this warehouse.');
                }
            }
        }
    }
}
