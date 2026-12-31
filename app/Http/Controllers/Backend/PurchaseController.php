<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\PurchaseFilterRequest;
use App\Http\Requests\Purchase\StorePurchaseRequest;
use App\Http\Requests\Purchase\UpdatePurchaseRequest;
use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Contracts\PurchaseServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(
        private readonly PurchaseServiceInterface $purchaseService
    ) {}

    /**
     * Display purchases.
     */
    public function index(PurchaseFilterRequest $request): View
    {
        Gate::authorize('viewAny', Purchase::class);

        $restaurantId = $this->getRestaurantId();

        $filters = $request->validated();

        if ($this->isBranchRestrictedUser()) {
            $filters['branch_ids'] = $this->getAssignedBranchIds();
        }

        $purchases = $this->purchaseService->getPurchases(
            $restaurantId,
            $filters,
            (int) ($filters['per_page'] ?? 10)
        );

        return view('backend.purchases.index', [
            'purchases' => $purchases,
            'filters' => $filters,
            'branches' => $this->availableBranches($restaurantId),
        ]);
    }

    /**
     * Show purchase creation form.
     */
    public function create(): View
    {
        Gate::authorize('create', Purchase::class);

        $restaurantId = $this->getRestaurantId();

        return view('backend.purchases.create', [
            'branches' => $this->availableBranches($restaurantId),

            'suppliers' => Supplier::where('restaurant_id', $restaurantId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),

            'inventoryItems' => InventoryItem::where('restaurant_id', $restaurantId)
                ->where('is_active', true)
                ->with([
                    'unit',
                    'ingredient',
                    'productVariation.product',
                ])
                ->orderBy('name')
                ->get(),

            'warehouses' => Warehouse::whereHas(
                'branch',
                fn ($query) => $query
                    ->where('restaurant_id', $restaurantId)
                    ->where('status', 'active')
            )
                ->where('status', 'active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Store a new purchase.
     */
    public function store(StorePurchaseRequest $request): RedirectResponse
    {
        Gate::authorize('create', Purchase::class);

        $restaurantId = $this->getRestaurantId();

        $purchase = $this->purchaseService->createPurchase(
            $restaurantId,
            $request->validated()
        );

        return redirect()
            ->route('admin.purchases.show', $purchase->id)
            ->with('success', 'Purchase created successfully.');
    }

    /**
     * Display purchase details.
     */
    public function show(string $purchase): View
    {
        $restaurantId = $this->getRestaurantId();

        $purchase = $this->purchaseService->getPurchase(
            $restaurantId,
            (int) $purchase
        );

        Gate::authorize('view', $purchase);

        return view('backend.purchases.show', compact('purchase'));
    }

    /**
     * Show purchase edit form.
     */
    public function edit(string $purchase): View
    {
        $restaurantId = $this->getRestaurantId();

        $purchase = $this->purchaseService->getPurchase(
            $restaurantId,
            (int) $purchase
        );

        Gate::authorize('update', $purchase);

        return view('backend.purchases.edit', [
            'purchase' => $purchase,

            'branches' => $this->availableBranches($restaurantId),

            'suppliers' => Supplier::where('restaurant_id', $restaurantId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),

            'inventoryItems' => InventoryItem::where('restaurant_id', $restaurantId)
                ->where('is_active', true)
                ->with([
                    'unit',
                    'ingredient',
                    'productVariation.product',
                ])
                ->orderBy('name')
                ->get(),

            'warehouses' => Warehouse::whereHas(
                'branch',
                fn ($query) => $query
                    ->where('restaurant_id', $restaurantId)
                    ->where('status', 'active')
            )
                ->where('status', 'active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Update an existing purchase.
     */
    public function update(
        UpdatePurchaseRequest $request,
        string $purchase
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $purchaseId = (int) $purchase;

        $existingPurchase = $this->purchaseService->getPurchase(
            $restaurantId,
            $purchaseId
        );

        Gate::authorize('update', $existingPurchase);

        $updatedPurchase = $this->purchaseService->updatePurchase(
            $restaurantId,
            $purchaseId,
            $request->validated()
        );

        return redirect()
            ->route('admin.purchases.show', $updatedPurchase->id)
            ->with('success', 'Purchase updated successfully.');
    }


    /**
     * Submit a draft purchase for approval.
     */
    public function submit(string $purchase): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseId = (int) $purchase;

        $existingPurchase = $this->purchaseService->getPurchase(
            $restaurantId,
            $purchaseId
        );

        Gate::authorize('submit', $existingPurchase);

        $this->purchaseService->submitPurchase(
            $restaurantId,
            $purchaseId
        );

        return redirect()
            ->route('admin.purchases.show', $purchaseId)
            ->with('success', 'Purchase submitted for approval successfully.');
    }

    /**
     * Approve a submitted purchase.
     */
    public function approve(string $purchase): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseId = (int) $purchase;

        $existingPurchase = $this->purchaseService->getPurchase(
            $restaurantId,
            $purchaseId
        );

        Gate::authorize('approve', $existingPurchase);

        $this->purchaseService->approvePurchase(
            $restaurantId,
            $purchaseId
        );

        return redirect()
            ->route('admin.purchases.show', $purchaseId)
            ->with('success', 'Purchase approved successfully.');
    }

    /**
     * Return a submitted purchase for revision.
     */
    public function returnForRevision(string $purchase): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseId = (int) $purchase;

        $existingPurchase = $this->purchaseService->getPurchase(
            $restaurantId,
            $purchaseId
        );

        Gate::authorize('returnForRevision', $existingPurchase);

        $this->purchaseService->returnPurchaseForRevision(
            $restaurantId,
            $purchaseId
        );

        return redirect()
            ->route('admin.purchases.show', $purchaseId)
            ->with('success', 'Purchase returned for revision successfully.');
    }

    /**
     * Cancel a purchase.
     */
    public function cancel(string $purchase): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseId = (int) $purchase;

        $existingPurchase = $this->purchaseService->getPurchase(
            $restaurantId,
            $purchaseId
        );

        Gate::authorize('cancel', $existingPurchase);

        $this->purchaseService->cancelPurchase(
            $restaurantId,
            $purchaseId
        );

        return redirect()
            ->route('admin.purchases.show', $purchaseId)
            ->with('success', 'Purchase cancelled successfully.');
    }


    /**
     * Delete a purchase.
     */
    public function destroy(string $purchase): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseId = (int) $purchase;

        $existingPurchase = $this->purchaseService->getPurchase(
            $restaurantId,
            $purchaseId
        );

        Gate::authorize('delete', $existingPurchase);

        $this->purchaseService->deletePurchase(
            $restaurantId,
            $purchaseId
        );

        return redirect()
            ->route('admin.purchases.index')
            ->with('success', 'Purchase deleted successfully.');
    }

    /**
     * Get the current restaurant ID.
     */
    private function getRestaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_unless(
                $restaurantId,
                403,
                'Please select a restaurant first.'
            );

            return (int) $restaurantId;
        }

        abort_unless($user->restaurant_id, 403);

        return (int) $user->restaurant_id;
    }

    /**
     * Check whether the user has restricted branch access.
     */
    private function isBranchRestrictedUser(): bool
    {
        return auth()->user()->hasAnyRole([
            'branch_manager',
            'staff',
        ]);
    }

    /**
     * Get assigned active branch IDs.
     */
    private function getAssignedBranchIds(): array
    {
        return auth()->user()
            ->branches()
            ->where('branches.status', 'active')
            ->wherePivot('status', 'active')
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Get available branches for the current user.
     */
    private function availableBranches(int $restaurantId)
    {
        return Branch::where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->when(
                $this->isBranchRestrictedUser(),
                fn ($query) => $query->whereIn(
                    'id',
                    $this->getAssignedBranchIds()
                )
            )
            ->orderBy('name')
            ->get();
    }
}
