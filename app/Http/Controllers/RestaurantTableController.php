<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\RestaurantTable\StoreRestaurantTableRequest;
use App\Http\Requests\RestaurantTable\UpdateRestaurantTableRequest;
use App\Models\Branch;
use App\Models\RestaurantTable;
use App\Services\Contracts\RestaurantTableServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class RestaurantTableController extends Controller
{
    public function __construct(
        protected RestaurantTableServiceInterface $restaurantTableService
    ) {}

    /**
     * Display restaurant tables.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RestaurantTable::class);

        $restaurantId = $this->restaurantId($request);
        $branchIds = $this->accessibleBranchIds($request);

        $tables = $this->restaurantTableService->getTables(
            $restaurantId,
            $branchIds,
            $request->only([
                'branch_id',
                'status',
                'is_active',
                'search',
            ])
        );

        $branches = $this->accessibleBranches($request);

        return view(
            'backend.restaurant-tables.index',
            compact('tables', 'branches')
        );
    }

    /**
     * Show the create form.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', RestaurantTable::class);

        $branches = $this->accessibleBranches($request);

        return view(
            'backend.restaurant-tables.create',
            compact('branches')
        );
    }

    /**
     * Store a new restaurant table.
     */
    public function store(
        StoreRestaurantTableRequest $request
    ): RedirectResponse {
        $restaurantId = $this->restaurantId($request);
        $branchIds = $this->accessibleBranchIds($request);

        $data = $request->validated();

        $branch = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('id', $branchIds)
            )
            ->findOrFail($data['branch_id']);

        Gate::authorize(
            'createForBranch',
            [RestaurantTable::class, $branch]
        );

        $this->restaurantTableService->createTable(
            $restaurantId,
            $data
        );

        return redirect()
            ->route('admin.restaurant-tables.index')
            ->with('success', 'Restaurant table created successfully.');
    }

    /**
     * Display a restaurant table.
     */
    public function show(
        Request $request,
        int $restaurantTable
    ): View {
        $table = $this->restaurantTableService->getTable(
            $this->restaurantId($request),
            $restaurantTable,
            $this->accessibleBranchIds($request)
        );

        Gate::authorize('view', $table);

        return view(
            'backend.restaurant-tables.show',
            compact('table')
        );
    }

    /**
     * Show the edit form.
     */
    public function edit(
        Request $request,
        int $restaurantTable
    ): View {
        $table = $this->restaurantTableService->getTable(
            $this->restaurantId($request),
            $restaurantTable,
            $this->accessibleBranchIds($request)
        );

        Gate::authorize('update', $table);

        $branches = $this->accessibleBranches($request);

        return view(
            'backend.restaurant-tables.edit',
            compact('table', 'branches')
        );
    }

    /**
     * Update a restaurant table.
     */
    public function update(
        UpdateRestaurantTableRequest $request,
        int $restaurantTable
    ): RedirectResponse {
        $restaurantId = $this->restaurantId($request);
        $branchIds = $this->accessibleBranchIds($request);

        $table = $this->restaurantTableService->getTable(
            $restaurantId,
            $restaurantTable,
            $branchIds
        );

        Gate::authorize('update', $table);

        $data = $request->validated();

        // Prevent moving an existing table to another branch.
        if (
            isset($data['branch_id'])
            && (int) $data['branch_id'] !== (int) $table->branch_id
        ) {
            abort(422, 'Changing a table branch is not allowed.');
        }

        // QR tokens must only be managed by the service.
        unset($data['qr_token']);

        $this->restaurantTableService->updateTable(
            $restaurantId,
            $restaurantTable,
            $data
        );

        return redirect()
            ->route('admin.restaurant-tables.index')
            ->with('success', 'Restaurant table updated successfully.');
    }

    /**
     * Delete a restaurant table.
     */
    public function destroy(
        Request $request,
        int $restaurantTable
    ): RedirectResponse {
        $restaurantId = $this->restaurantId($request);

        $table = $this->restaurantTableService->getTable(
            $restaurantId,
            $restaurantTable,
            $this->accessibleBranchIds($request)
        );

        Gate::authorize('delete', $table);

        $this->restaurantTableService->deleteTable(
            $restaurantId,
            $restaurantTable
        );

        return redirect()
            ->route('admin.restaurant-tables.index')
            ->with('success', 'Restaurant table deleted successfully.');
    }

    /**
     * Print all active table QR codes for a branch.
     */
    public function printBranchQrs(
        Request $request,
        int $branch
    ): View {
        Gate::authorize('viewAny', RestaurantTable::class);

        $restaurantId = $this->restaurantId($request);
        $branchIds = $this->accessibleBranchIds($request);

        // Ensure the branch belongs to the selected restaurant
        // and is accessible to the authenticated user.
        $selectedBranch = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('id', $branchIds)
            )
            ->findOrFail($branch);

        // Get active tables belonging to this branch.
        $tables = RestaurantTable::query()
            ->where('branch_id', $selectedBranch->id)
            ->where('is_active', true)
            ->orderBy('table_number')
            ->get();

        $qrCodes = $tables->map(function ($table) {
            Gate::authorize('view', $table);

            $url = url('/q/' . $table->qr_token);

            return [
                'table' => $table,
                'url' => $url,
                'qrCode' => QrCode::format('svg')
                    ->size(220)
                    ->margin(2)
                    ->generate($url),
            ];
        });

        return view(
            'backend.restaurant-tables.print-branch-qr',
            compact('selectedBranch', 'qrCodes')
        );
    }

    /**
     * Display a table QR code.
     */
    public function qr(
        Request $request,
        int $restaurantTable
    ): View {
        $table = $this->restaurantTableService->getTable(
            $this->restaurantId($request),
            $restaurantTable,
            $this->accessibleBranchIds($request)
        );

        Gate::authorize('view', $table);

        $url = url('/q/' . $table->qr_token);

        $qrCode = QrCode::format('svg')
            ->size(320)
            ->margin(2)
            ->generate($url);

        return view(
            'backend.restaurant-tables.qr',
            compact('table', 'url', 'qrCode')
        );
    }

    /**
     * Download a table QR code as SVG.
     */
    public function downloadQr(
        Request $request,
        int $restaurantTable
    ) {
        $table = $this->restaurantTableService->getTable(
            $this->restaurantId($request),
            $restaurantTable,
            $this->accessibleBranchIds($request)
        );

        Gate::authorize('view', $table);

        $url = url('/q/' . $table->qr_token);

        $qrCode = QrCode::format('svg')
            ->size(600)
            ->margin(2)
            ->generate($url);

        $filename = 'table-' . $table->table_number . '-qr.svg';

        return response($qrCode, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Regenerate a table QR token.
     */
    public function regenerateQr(
        Request $request,
        int $restaurantTable
    ): RedirectResponse {
        $restaurantId = $this->restaurantId($request);

        $table = $this->restaurantTableService->getTable(
            $restaurantId,
            $restaurantTable,
            $this->accessibleBranchIds($request)
        );

        Gate::authorize('update', $table);

        $this->restaurantTableService->regenerateQrToken(
            $restaurantId,
            $restaurantTable
        );

        return redirect()
            ->route('admin.restaurant-tables.qr', $restaurantTable)
            ->with('success', 'Table QR code regenerated successfully. The previous QR code is now invalid.');
    }

    /**
     * Get the current restaurant ID.
     */
    private function restaurantId(Request $request): int
    {
        $user = $request->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(
                !$restaurantId,
                422,
                'Please select a restaurant first.'
            );

            return (int) $restaurantId;
        }

        abort_if(
            !$user->restaurant_id,
            403,
            'Your account is not assigned to a restaurant.'
        );

        return (int) $user->restaurant_id;
    }

    /**
     * Get accessible branch IDs.
     *
     * Null means all branches within the current restaurant.
     */
    private function accessibleBranchIds(Request $request): ?array
    {
        $user = $request->user();

        if (
            $user->hasRole('super_admin')
            || $user->hasRole('restaurant_admin')
        ) {
            return null;
        }

        return $user->branches()
            ->wherePivot('status', 'active')
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Get branches accessible by the authenticated user.
     */
    private function accessibleBranches(Request $request)
    {
        $user = $request->user();
        $restaurantId = $this->restaurantId($request);
        $branchIds = $this->accessibleBranchIds($request);

        return Branch::query()
            ->select('id', 'restaurant_id', 'name')
            ->where('restaurant_id', $restaurantId)
            ->when(
                $branchIds !== null,
                fn ($query) => $query->whereIn('id', $branchIds)
            )
            ->orderBy('name')
            ->get();
    }
}
