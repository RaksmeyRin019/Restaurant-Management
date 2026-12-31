<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInventoryItemRequest;
use App\Http\Requests\UpdateInventoryItemRequest;
use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\ProductVariation;
use App\Models\Restaurant;
use App\Models\Unit;
use App\Services\Contracts\InventoryItemServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function __construct(
        protected InventoryItemServiceInterface $inventoryItemService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $restaurantId = $this->getRestaurantId();

        $inventoryItems = $this->inventoryItemService->getInventoryItems(
            $restaurantId,
            $request->only([
                'search',
                'item_type',
                'is_active',
            ])
        );

        return view('backend.inventory-items.index', compact(
            'inventoryItems'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', InventoryItem::class);

        $restaurantId = $this->getRestaurantId();

        $ingredients = Ingredient::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $productVariations = ProductVariation::query()
            ->with('product')
            ->where('status', 'active')
            ->whereHas('product', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->orderBy('name')
            ->get();

        $units = Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('backend.inventory-items.create', compact(
            'ingredients',
            'productVariations',
            'units'
        ));
    }

    public function store(
        StoreInventoryItemRequest $request
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $this->inventoryItemService->createInventoryItem(
            $restaurantId,
            $request->validated()
        );

        return redirect()
            ->route('admin.inventory-items.index')
            ->with('success', 'Inventory item created successfully.');
    }

    public function show(int $inventoryItem): View
    {
        $restaurantId = $this->getRestaurantId();

        $item = $this->inventoryItemService->getInventoryItem(
            $restaurantId,
            $inventoryItem
        );

        Gate::authorize('view', $item);

        return view('backend.inventory-items.show', compact('item'));
    }

    public function edit(int $inventoryItem): View
    {
        $restaurantId = $this->getRestaurantId();

        $item = $this->inventoryItemService->getInventoryItem(
            $restaurantId,
            $inventoryItem
        );

        Gate::authorize('update', $item);

        $ingredients = Ingredient::query()
            ->where('restaurant_id', $restaurantId)
            ->where(function ($query) use ($item) {
                $query->where('status', 'active')
                    ->orWhere('id', $item->ingredient_id);
            })
            ->orderBy('name')
            ->get();

        $productVariations = ProductVariation::query()
            ->with('product')
            ->where(function ($query) use ($item) {
                $query->where('status', 'active')
                    ->orWhere('id', $item->product_variation_id);
            })
            ->whereHas('product', function ($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId);
            })
            ->orderBy('name')
            ->get();

        $units = Unit::query()
            ->where(function ($query) use ($item) {
                $query->where('is_active', true)
                    ->orWhere('id', $item->unit_id);
            })
            ->orderBy('name')
            ->get();

        return view('backend.inventory-items.edit', compact(
            'item',
            'ingredients',
            'productVariations',
            'units'
        ));
    }

    public function update(
        UpdateInventoryItemRequest $request,
        int $inventoryItem
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $item = $this->inventoryItemService->getInventoryItem(
            $restaurantId,
            $inventoryItem
        );

        Gate::authorize('update', $item);

        $this->inventoryItemService->updateInventoryItem(
            $restaurantId,
            $inventoryItem,
            $request->validated()
        );

        return redirect()
            ->route('admin.inventory-items.index')
            ->with('success', 'Inventory item updated successfully.');
    }

    public function destroy(int $inventoryItem): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $item = $this->inventoryItemService->getInventoryItem(
            $restaurantId,
            $inventoryItem
        );

        Gate::authorize('delete', $item);

        $this->inventoryItemService->deleteInventoryItem(
            $restaurantId,
            $inventoryItem
        );

        return redirect()
            ->route('admin.inventory-items.index')
            ->with('success', 'Inventory item deleted successfully.');
    }

    private function getRestaurantId(): int
    {
        $user = auth()->user();

        abort_unless($user, 401);

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            if (!$restaurantId) {
                abort(403, 'Please select a restaurant first.');
            }

            $exists = Restaurant::query()
                ->whereKey($restaurantId)
                ->exists();

            if (!$exists) {
                session()->forget('selected_restaurant_id');

                abort(403, 'Selected restaurant does not exist.');
            }

            return (int) $restaurantId;
        }

        if ($user->hasRole('restaurant_admin')) {
            abort_unless(
                $user->restaurant_id,
                403,
                'Your account has not been assigned to a restaurant.'
            );

            return (int) $user->restaurant_id;
        }

        abort(403, 'You are not authorized to manage inventory items.');
    }
}
