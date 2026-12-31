<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\StoreSupplierRequest as SupplierStoreSupplierRequest;
use App\Http\Requests\Supplier\SupplierFilterRequest;
use App\Http\Requests\Supplier\UpdateSupplierRequest as SupplierUpdateSupplierRequest;
use App\Models\Supplier;
use App\Services\Contracts\SupplierServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(
        private readonly SupplierServiceInterface $supplierService
    ) {}

    private function getRestaurantId(): int
    {
        $user = Auth::user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(!$restaurantId, 403, 'Please select a restaurant first.');

            return (int) $restaurantId;
        }

        abort_if(!$user->restaurant_id, 403);

        return (int) $user->restaurant_id;
    }

    public function index(SupplierFilterRequest $request): View
    {
        Gate::authorize('viewAny', Supplier::class);

        $restaurantId = $this->getRestaurantId();

        $filters = $request->validated();

        $suppliers = $this->supplierService->getSuppliers(
            $restaurantId,
            $filters
        );

        return view('backend.suppliers.index', compact(
            'suppliers',
            'filters'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', Supplier::class);

        return view('backend.suppliers.create');
    }

    public function store(SupplierStoreSupplierRequest $request): RedirectResponse
    {
        Gate::authorize('create', Supplier::class);

        $this->supplierService->createSupplier(
            $this->getRestaurantId(),
            $request->validated()
        );

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    public function show(int $supplier): View
    {
        $supplier = $this->supplierService->getSupplier(
            $this->getRestaurantId(),
            $supplier
        );

        Gate::authorize('view', $supplier);

        return view('backend.suppliers.show', compact('supplier'));
    }

    public function edit(int $supplier): View
    {
        $supplier = $this->supplierService->getSupplier(
            $this->getRestaurantId(),
            $supplier
        );

        Gate::authorize('update', $supplier);

        return view('backend.suppliers.edit', compact('supplier'));
    }

    public function update(
        SupplierUpdateSupplierRequest $request,
        int $supplier
    ): RedirectResponse {
        $supplier = $this->supplierService->getSupplier(
            $this->getRestaurantId(),
            $supplier
        );

        Gate::authorize('update', $supplier);

        $this->supplierService->updateSupplier(
            $this->getRestaurantId(),
            $supplier->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', 'Supplier updated successfully.');
    }

    public function destroy(int $supplier): RedirectResponse
    {
        $supplier = $this->supplierService->getSupplier(
            $this->getRestaurantId(),
            $supplier
        );

        Gate::authorize('delete', $supplier);

        $this->supplierService->deleteSupplier(
            $this->getRestaurantId(),
            $supplier->id
        );

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', 'Supplier deleted successfully.');
    }
}