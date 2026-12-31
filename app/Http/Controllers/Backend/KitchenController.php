<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kitchen\AssignKitchenStaffRequest;
use App\Http\Requests\Kitchen\KitchenFilterRequest;
use App\Http\Requests\Kitchen\UpdateKitchenNotesRequest;
use App\Http\Requests\Kitchen\UpdateKitchenPriorityRequest;
use App\Http\Requests\Kitchen\UpdateKitchenStatusRequest;
use App\Models\Branch;
use App\Models\KitchenOrderItem;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Interfaces\KitchenOrderItemServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KitchenController extends Controller
{
    public function __construct(
        protected KitchenOrderItemServiceInterface $kitchenService
    ) {}

    /**
     * Get the active restaurant context.
     */
    private function restaurantId(): int
    {
        $user = auth()->user();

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

        if (
            $user->hasRole([
                'restaurant_admin',
                'branch_manager',
                'staff',
            ]) && $user->restaurant_id
        ) {
            return (int) $user->restaurant_id;
        }

        abort(403, 'You are not authorized to access this restaurant.');
    }

    /**
     * Get branch restrictions for the current user.
     *
     * Null means all branches within the restaurant.
     * An empty array means no assigned branches.
     */
    private function branchIds(): ?array
    {
        $user = auth()->user();

        if (
            $user->hasRole('super_admin') ||
            $user->hasRole('restaurant_admin')
        ) {
            return null;
        }

        if ($user->hasRole(['branch_manager', 'staff'])) {
            return $user->branches()
                ->where('branches.restaurant_id', $this->restaurantId())
                ->where('branches.status', 'active')
                ->wherePivot('status', 'active')
                ->pluck('branches.id')
                ->map(fn ($id) => (int) $id)
                ->toArray();
        }

        abort(403, 'You are not authorized to access branches.');
    }

    /**
     * Kitchen display board.
     */
    public function index(KitchenFilterRequest $request): View
    {
        Gate::authorize('viewAny', KitchenOrderItem::class);

        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds();

        $filters = $request->validated();

        // Prevent users from selecting branches outside their assignments.
        if (
            isset($filters['branch_id']) &&
            $branchIds !== null &&
            !in_array((int) $filters['branch_id'], $branchIds, true)
        ) {
            abort(403, 'You do not have access to this branch.');
        }

        $perPage = (int) ($filters['per_page'] ?? 20);

        $kitchenItems = $this->kitchenService->getKitchenItems(
            $restaurantId,
            $filters,
            $branchIds,
            $perPage
        );

        $branchesQuery = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name');

        if ($branchIds !== null) {
            $branchesQuery->whereIn('id', $branchIds);
        }

        $branches = $branchesQuery->get(['id', 'name']);

        return view('backend.kitchen.index', compact(
            'kitchenItems',
            'branches',
            'filters'
        ));
    }

    /**
     * Show one kitchen item.
     */
    public function show(int $kitchenItem): View
    {
        Gate::authorize('viewAny', KitchenOrderItem::class);

        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds();

        $item = $this->kitchenService->getKitchenItem(
            $restaurantId,
            $kitchenItem,
            $branchIds
        );

        Gate::authorize('view', $item);

        $branchId = $item->orderItem->order->branch_id;

        $staffMembers = User::query()
            ->where('restaurant_id', $restaurantId)
            ->whereHas('branches', function ($query) use ($branchId) {
                $query->where('branches.id', $branchId)
                    ->where('user_branches.status', 'active');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('backend.kitchen.show', [
            'kitchenItem' => $item,
            'staffMembers' => $staffMembers,
        ]);
    }

    /**
     * Update kitchen item status.
     */
    public function updateStatus(
        UpdateKitchenStatusRequest $request,
        int $kitchenItem
    ): RedirectResponse {
        $item = $this->kitchenService->getKitchenItem(
            $this->restaurantId(),
            $kitchenItem,
            $this->branchIds()
        );

        Gate::authorize('updateStatus', $item);

        $this->kitchenService->updateStatus(
            $this->restaurantId(),
            $kitchenItem,
            $request->validated('status'),
            $this->branchIds()
        );

        return redirect()
            ->back()
            ->with('success', 'Kitchen item status updated successfully.');
    }

    /**
     * Assign or unassign kitchen staff.
     */
    public function assignStaff(
        AssignKitchenStaffRequest $request,
        int $kitchenItem
    ): RedirectResponse {
        $item = $this->kitchenService->getKitchenItem(
            $this->restaurantId(),
            $kitchenItem,
            $this->branchIds()
        );

        Gate::authorize('assign', $item);

        $this->kitchenService->assignStaff(
            $this->restaurantId(),
            $kitchenItem,
            $request->validated('assigned_to'),
            $this->branchIds()
        );

        return redirect()
            ->back()
            ->with('success', 'Kitchen staff assignment updated successfully.');
    }

    /**
     * Update kitchen item priority.
     */
    public function updatePriority(
        UpdateKitchenPriorityRequest $request,
        int $kitchenItem
    ): RedirectResponse {
        $item = $this->kitchenService->getKitchenItem(
            $this->restaurantId(),
            $kitchenItem,
            $this->branchIds()
        );

        Gate::authorize('updatePriority', $item);

        $this->kitchenService->updatePriority(
            $this->restaurantId(),
            $kitchenItem,
            (int) $request->validated('priority'),
            $this->branchIds()
        );

        return redirect()
            ->back()
            ->with('success', 'Kitchen priority updated successfully.');
    }

    /**
     * Update kitchen notes.
     */
    public function updateNotes(
        UpdateKitchenNotesRequest $request,
        int $kitchenItem
    ): RedirectResponse {
        $item = $this->kitchenService->getKitchenItem(
            $this->restaurantId(),
            $kitchenItem,
            $this->branchIds()
        );

        Gate::authorize('updateNotes', $item);

        $this->kitchenService->updateNotes(
            $this->restaurantId(),
            $kitchenItem,
            $request->validated('kitchen_notes'),
            $this->branchIds()
        );

        return redirect()
            ->back()
            ->with('success', 'Kitchen notes updated successfully.');
    }
}