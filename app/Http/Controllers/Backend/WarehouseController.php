<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWarehouseRequest;
use App\Http\Requests\UpdateWarehouseRequest;
use App\Models\Branch;
use App\Models\Warehouse;
use App\Services\Contracts\WarehouseServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class WarehouseController extends Controller
{
    public function __construct(
        protected WarehouseServiceInterface $warehouseService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Warehouse::class);

        $filters = $request->only([
            'search',
            'branch_id',
            'status',
            'is_default',
        ]);

        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $warehouses = $this->warehouseService->getWarehouses(
            $request->user(),
            $filters,
            $perPage
        );

        $branches = $this->getAccessibleBranches($request);

        return view('backend.warehouses.index', compact(
            'warehouses',
            'branches',
            'filters'
        ));
    }

    public function create(Request $request): View
    {
        $branches = $this->getAccessibleBranches($request);

        if ($branches->isEmpty()) {
            abort(403, 'You do not have access to any branch.');
        }

        return view('backend.warehouses.create', compact('branches'));
    }

    public function store(
        StoreWarehouseRequest $request
    ): RedirectResponse {
        $branch = Branch::query()
            ->findOrFail($request->validated('branch_id'));

        Gate::authorize('create', [Warehouse::class, $branch]);

        $this->warehouseService->createWarehouse(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('admin.warehouses.index')
            ->with('success', 'Warehouse created successfully.');
    }

    public function show(
        Request $request,
        int $warehouse
    ): View {
        $warehouse = $this->warehouseService->getWarehouse(
            $request->user(),
            $warehouse
        );

        Gate::authorize('view', $warehouse);

        return view('backend.warehouses.show', compact('warehouse'));
    }

    public function edit(
        Request $request,
        int $warehouse
    ): View {
        $warehouse = $this->warehouseService->getWarehouse(
            $request->user(),
            $warehouse
        );

        Gate::authorize('update', $warehouse);

        $branches = $this->getAccessibleBranches($request);

        return view('backend.warehouses.edit', compact(
            'warehouse',
            'branches'
        ));
    }

    public function update(
        UpdateWarehouseRequest $request,
        int $warehouse
    ): RedirectResponse {
        $warehouse = $this->warehouseService->getWarehouse(
            $request->user(),
            $warehouse
        );

        Gate::authorize('update', $warehouse);

        $this->warehouseService->updateWarehouse(
            $request->user(),
            $warehouse->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.warehouses.index')
            ->with('success', 'Warehouse updated successfully.');
    }

    public function destroy(
        Request $request,
        int $warehouse
    ): RedirectResponse {
        $warehouse = $this->warehouseService->getWarehouse(
            $request->user(),
            $warehouse
        );

        Gate::authorize('delete', $warehouse);

        $this->warehouseService->deleteWarehouse(
            $request->user(),
            $warehouse->id
        );

        return redirect()
            ->route('admin.warehouses.index')
            ->with('success', 'Warehouse deleted successfully.');
    }

    private function getAccessibleBranches(Request $request)
    {
        $user = $request->user();

        $query = Branch::query()->orderBy('name');

        if ($user->hasRole('super_admin')) {
            return $query->get();
        }

        if ($user->hasRole('restaurant_admin')) {
            return $query
                ->where('restaurant_id', $user->restaurant_id)
                ->get();
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            return $query
                ->whereHas('users', function ($userQuery) use ($user) {
                    $userQuery
                        ->where('users.id', $user->id)
                        ->where('user_branches.status', 'active');
                })
                ->get();
        }

        return collect();
    }
}
