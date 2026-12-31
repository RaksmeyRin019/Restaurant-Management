<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseReceipt\PurchaseReceiptFilterRequest;
use App\Http\Requests\PurchaseReceipt\StorePurchaseReceiptRequest;
use App\Http\Requests\PurchaseReceipt\UpdatePurchaseReceiptRequest;
use App\Models\Purchase;
use App\Models\PurchaseReceipt;
use App\Models\Restaurant;
use App\Models\Warehouse;
use App\Services\Contracts\PurchaseReceiptServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PurchaseReceiptController extends Controller
{
    public function __construct(
        protected PurchaseReceiptServiceInterface $receiptService
    ) {}

    public function index(
        PurchaseReceiptFilterRequest $request
    ): View {
        Gate::authorize('viewAny', PurchaseReceipt::class);

        $restaurantId = $this->getRestaurantId();
        $filters = $request->validated();

        if ($this->isBranchRestrictedUser()) {
            $filters['branch_ids'] = $this->getAssignedBranchIds();
        }

        $receipts = $this->receiptService->getReceipts(
            $restaurantId,
            $filters,
            (int) ($filters['per_page'] ?? 10)
        );

        return view('backend.purchase-receipts.index', [
            'receipts' => $receipts,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', PurchaseReceipt::class);

        $restaurantId = $this->getRestaurantId();

        return view('backend.purchase-receipts.create', [
            'purchases' => $this->availablePurchases($restaurantId),
            'warehouses' => $this->availableWarehouses($restaurantId),
        ]);
    }

    public function store(
        StorePurchaseReceiptRequest $request
    ): RedirectResponse {
        Gate::authorize('create', PurchaseReceipt::class);

        $restaurantId = $this->getRestaurantId();
        $data = $request->validated();

        $purchase = Purchase::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($data['purchase_id']);

        $this->ensurePurchaseBranchAccess($purchase);

        $receipt = $this->receiptService->createReceipt(
            $restaurantId,
            $data
        );

        return redirect()
            ->route('admin.purchase-receipts.show', $receipt->id)
            ->with('success', 'Purchase receipt created successfully.');
    }

    public function show(string $receipt): View
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseReceipt = $this->receiptService->getReceipt(
            $restaurantId,
            (int) $receipt
        );

        Gate::authorize('view', $purchaseReceipt);

        return view('backend.purchase-receipts.show', [
            'receipt' => $purchaseReceipt,
        ]);
    }

    public function edit(string $receipt): View
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseReceipt = $this->receiptService->getReceipt(
            $restaurantId,
            (int) $receipt
        );

        Gate::authorize('update', $purchaseReceipt);

        return view('backend.purchase-receipts.edit', [
            'receipt' => $purchaseReceipt,
            'warehouses' => $this->availableWarehouses($restaurantId),
        ]);
    }

    public function update(
        UpdatePurchaseReceiptRequest $request,
        string $receipt
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $purchaseReceipt = $this->receiptService->getReceipt(
            $restaurantId,
            (int) $receipt
        );

        Gate::authorize('update', $purchaseReceipt);

        $updatedReceipt = $this->receiptService->updateReceipt(
            $restaurantId,
            $purchaseReceipt->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.purchase-receipts.show', $updatedReceipt->id)
            ->with('success', 'Purchase receipt updated successfully.');
    }

    public function destroy(string $receipt): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseReceipt = $this->receiptService->getReceipt(
            $restaurantId,
            (int) $receipt
        );

        Gate::authorize('delete', $purchaseReceipt);

        $this->receiptService->deleteReceipt(
            $restaurantId,
            $purchaseReceipt->id
        );

        return redirect()
            ->route('admin.purchase-receipts.index')
            ->with('success', 'Purchase receipt deleted successfully.');
    }

    public function complete(string $receipt): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $purchaseReceipt = $this->receiptService->getReceipt(
            $restaurantId,
            (int) $receipt
        );

        Gate::authorize('complete', $purchaseReceipt);

        $completedReceipt = $this->receiptService->completeReceipt(
            $restaurantId,
            $purchaseReceipt->id
        );

        return redirect()
            ->route('admin.purchase-receipts.show', $completedReceipt->id)
            ->with('success', 'Purchase receipt completed and inventory updated successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Private Helpers
    |--------------------------------------------------------------------------
    */

    private function getRestaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = (int) session('selected_restaurant_id');

            if (!$restaurantId) {
                abort(403, 'Please select a restaurant first.');
            }

            $restaurantExists = Restaurant::query()
                ->whereKey($restaurantId)
                ->where('status', 'active')
                ->exists();

            if (!$restaurantExists) {
                abort(403, 'The selected restaurant is unavailable.');
            }

            return $restaurantId;
        }

        if (!$user->restaurant_id) {
            abort(403, 'Your account is not assigned to a restaurant.');
        }

        return (int) $user->restaurant_id;
    }

    private function isBranchRestrictedUser(): bool
    {
        return auth()->user()->hasAnyRole([
            'branch_manager',
            'staff',
        ]);
    }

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

    private function ensurePurchaseBranchAccess(Purchase $purchase): void
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            return;
        }

        if ((int) $user->restaurant_id !== (int) $purchase->restaurant_id) {
            abort(403, 'You cannot access this purchase.');
        }

        if ($user->hasRole('restaurant_admin')) {
            return;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            $hasAccess = $user->branches()
                ->where('branches.id', $purchase->branch_id)
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->exists();

            if ($hasAccess) {
                return;
            }
        }

        abort(403, 'You do not have access to this purchase branch.');
    }

    private function availablePurchases(int $restaurantId)
    {
        $query = Purchase::query()
            ->where('restaurant_id', $restaurantId)
            ->whereIn('status', ['approved', 'partially_received'])
            ->whereHas('branch', function ($branchQuery) {
                $branchQuery->where('status', 'active');
            })
            ->with([
                'branch:id,name',
                'supplier:id,name',
                'items.inventoryItem.unit',
            ])
            ->latest('id');

        if ($this->isBranchRestrictedUser()) {
            $query->whereIn('branch_id', $this->getAssignedBranchIds());
        }

        return $query->get();
    }

    private function availableWarehouses(int $restaurantId)
    {
        $query = Warehouse::query()
            ->where('status', 'active')
            ->whereHas('branch', function ($branchQuery) use ($restaurantId) {
                $branchQuery
                    ->where('restaurant_id', $restaurantId)
                    ->where('status', 'active');
            })
            ->with('branch:id,name')
            ->orderBy('name');

        if ($this->isBranchRestrictedUser()) {
            $query->whereIn('branch_id', $this->getAssignedBranchIds());
        }

        return $query->get();
    }
}
