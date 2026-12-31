<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Http\Requests\Staff\UpdateStaffRequest;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Contracts\UserServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function __construct(
        protected UserServiceInterface $userService
    ) {}

    /**
     * Display staff members.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds();

        $filters = $request->only([
            'search',
            'branch_id',
            'role',
            'status',
        ]);

        if (
            !empty($filters['branch_id'])
            && $branchIds !== null
            && !in_array((int) $filters['branch_id'], $branchIds, true)
        ) {
            abort(403, 'You cannot access this branch.');
        }

        $perPage = min(max($request->integer('per_page', 10), 1), 100);

        $staffMembers = $this->userService->getStaffMembers(
            $restaurantId,
            $branchIds,
            $filters,
            $perPage
        );

        $branches = $this->accessibleBranches($restaurantId, $branchIds);

        return view('backend.staff.index', compact(
            'staffMembers',
            'branches',
            'filters'
        ));
    }

    /**
     * Show the create staff form.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds();

        $branches = $this->accessibleBranches($restaurantId, $branchIds);
        $roles = $this->availableRoles();

        return view('backend.staff.create', compact(
            'branches',
            'roles'
        ));
    }

    /**
     * Store a new staff member.
     */
    public function store(StoreStaffRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $restaurantId = $this->restaurantId();
        $data = $request->validated();

        $this->authorizeRoleAssignment($request->user(), $data['role']);

        if ($data['role'] !== 'restaurant_admin') {
            abort_unless(
                $request->user()->can('users.assign-branches'),
                403,
                'You are not allowed to assign branches.'
            );
        }

        $this->userService->createStaff($restaurantId, $data);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', 'Staff member created successfully.');
    }

    /**
     * Display staff details.
     */
    public function show(int $staff): View
    {
        $restaurantId = $this->restaurantId();
        $branchIds = $this->branchIds();

        $staffMember = $this->userService->getStaffMember(
            $restaurantId,
            $staff,
            $branchIds
        );

        abort_if(!$staffMember, 404);

        $this->protectStaffAccount($staffMember);

        Gate::authorize('view', $staffMember);

        return view('backend.staff.show', compact('staffMember'));
    }

    /**
     * Show the edit staff form.
     */
    public function edit(int $staff): View
    {
        $restaurantId = $this->restaurantId();

        $staffMember = $this->userService->getStaffMember(
            $restaurantId,
            $staff,
            null
        );

        abort_if(!$staffMember, 404);

        $this->protectStaffAccount($staffMember);

        Gate::authorize('update', $staffMember);

        $branches = $this->accessibleBranches(
            $restaurantId,
            $this->branchIds()
        );

        $roles = $this->availableRoles();

        return view('backend.staff.edit', compact(
            'staffMember',
            'branches',
            'roles'
        ));
    }

    /**
     * Update staff details and assignments.
     */
    public function update(UpdateStaffRequest $request, int $staff): RedirectResponse
    {
        $restaurantId = $this->restaurantId();

        $staffMember = $this->userService->getStaffMember(
            $restaurantId,
            $staff,
            null
        );

        abort_if(!$staffMember, 404);

        $this->protectStaffAccount($staffMember);

        Gate::authorize('update', $staffMember);

        $data = $request->validated();

        // Check permission to assign roles.
        $this->authorizeRoleAssignment(
            $request->user(),
            $data['role']
        );

        // Branch assignments are required only for branch-based roles.
        if ($data['role'] !== 'restaurant_admin') {
            abort_unless(
                $request->user()->can('users.assign-branches'),
                403,
                'You do not have permission to assign branches.'
            );
        }

        $this->userService->updateStaff($staffMember, $data);

        return redirect()
            ->route('admin.staff.show', $staffMember->id)
            ->with('success', 'Staff member updated successfully.');
    }

    /**
     * Activate or deactivate a staff account.
     */
    public function toggleStatus(int $staff): RedirectResponse
    {
        $restaurantId = $this->restaurantId();

        $staffMember = $this->userService->getStaffMember(
            $restaurantId,
            $staff,
            null
        );

        abort_if(!$staffMember, 404);

        $this->protectStaffAccount($staffMember);

        Gate::authorize('update', $staffMember);

        $staffMember->update([
            'is_active' => !$staffMember->is_active,
        ]);

        return back()->with(
            'success',
            $staffMember->is_active
                ? 'Staff account activated successfully.'
                : 'Staff account deactivated successfully.'
        );
    }

    /**
     * Resolve the restaurant context.
     */
    private function restaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(!$restaurantId, 403, 'Please select a restaurant first.');

            $restaurantExists = Restaurant::query()
                ->whereKey($restaurantId)
                ->where('status', 'active')
                ->exists();

            abort_unless(
                $restaurantExists,
                403,
                'The selected restaurant is unavailable.'
            );

            return (int) $restaurantId;
        }

        abort_if(!$user->restaurant_id, 403);

        return (int) $user->restaurant_id;
    }

    /**
     * Resolve branch restrictions.
     *
     * Null means restaurant-wide access.
     */
    private function branchIds(): ?array
    {
        $user = auth()->user();

        if (
            $user->hasRole('super_admin')
            || $user->hasRole('restaurant_admin')
        ) {
            return null;
        }

        return $user->branches()
            ->where('branches.status', 'active')
            ->wherePivot('status', 'active')
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Return branches accessible to the current user.
     */
    private function accessibleBranches(
        int $restaurantId,
        ?array $branchIds
    ) {
        $query = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name');

        if ($branchIds !== null) {
            $query->whereIn('id', $branchIds);
        }

        return $query->get(['id', 'name', 'branch_code']);
    }

    /**
     * Available staff roles.
     */
    private function availableRoles(): array
    {
        $names = auth()->user()->hasRole('super_admin')
            ? ['restaurant_admin', 'branch_manager', 'staff']
            : ['branch_manager', 'staff'];

        return Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $names)
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /**
     * Protect privileged and self accounts.
     */
    private function protectStaffAccount(User $staff): void
    {
        abort_if(
            $staff->hasRole('super_admin'),
            403,
            'Super administrator accounts cannot be managed here.'
        );

        abort_if(
            (int) $staff->id === (int) auth()->id(),
            403,
            'You cannot manage your own account here.'
        );

        if (
            $staff->hasRole('restaurant_admin')
            && !auth()->user()->hasRole('super_admin')
        ) {
            abort(403, 'Only a super administrator can manage restaurant administrators.');
        }
    }

    /**
     * Check role assignment permission.
     */
    private function authorizeRoleAssignment(User $user, string $role): void
    {
        abort_unless(
            $user->can('users.assign-roles'),
            403,
            'You are not allowed to assign roles.'
        );

        if ($role === 'restaurant_admin') {
            abort_unless(
                $user->hasRole('super_admin'),
                403,
                'Only super administrators can assign the restaurant administrator role.'
            );
        }
    }
}
