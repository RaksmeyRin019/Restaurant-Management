<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\StoreBranchRequest;
use App\Http\Requests\Branch\UpdateBranchRequest;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Contracts\BranchServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Illuminate\Support\Collection;

class BranchController extends Controller
{
    public function __construct(
        protected BranchServiceInterface $branchService
    ) {}

    /**
     * Display all accessible branches.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Branch::class);

        $filters = $request->only([
            'search',
            'status',
            'restaurant_id',
        ]);

        $perPage = min(
            max($request->integer('per_page', 10), 1),
            100
        );

        $branches = $this->branchService->getBranches(
            $request->user(),
            $filters,
            $perPage
        );

        // Get accessible restaurants
        $restaurants = $this->accessibleRestaurants(
            $request->user()
        );

        return view('backend.branches.index', compact(
            'branches',
            'restaurants'
        ));
    }

    /**
     * Show the create branch form.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Branch::class);

        $restaurants = $this->accessibleRestaurants(
            $request->user()
        );

        return view('backend.branches.create', compact(
            'restaurants'
        ));
    }

    /**
     * Store a newly created branch.
     */
    public function store(
        StoreBranchRequest $request
    ): RedirectResponse {
        $data = $request->validated();

        Gate::authorize('createForRestaurant', [
            Branch::class,
            (int) $data['restaurant_id'],
        ]);

        $this->branchService->createBranch($data);

        return redirect()
            ->route('admin.branches.index')
            ->with('success', 'Branch created successfully.');
    }

    /**
     * Display branch details.
     */
    public function show(
        Request $request,
        int $branch
    ): View {
        $branch = $this->branchService->getBranch(
            $request->user(),
            $branch
        );

        Gate::authorize('view', $branch);

        return view('backend.branches.show', compact(
            'branch'
        ));
    }

    /**
     * Show the edit branch form.
     */
    public function edit(
        Request $request,
        int $branch
    ): View {
        $branch = $this->branchService->getBranch(
            $request->user(),
            $branch
        );

        Gate::authorize('update', $branch);

        $restaurants = $this->accessibleRestaurants(
            $request->user()
        );

        return view('backend.branches.edit', compact(
            'branch',
            'restaurants'
        ));
    }

    /**
     * Update the specified branch.
     */
    public function update(
        UpdateBranchRequest $request,
        int $branch
    ): RedirectResponse {
        $branch = $this->branchService->getBranch(
            $request->user(),
            $branch
        );

        Gate::authorize('update', $branch);

        $data = $request->validated();

        $this->branchService->updateBranch(
            $request->user(),
            $branch->id,
            $data
        );

        return redirect()
            ->route('admin.branches.index')
            ->with('success', 'Branch updated successfully.');
    }

    /**
     * Soft delete the specified branch.
     */
    public function destroy(
        Request $request,
        int $branch
    ): RedirectResponse {
        $branch = $this->branchService->getBranch(
            $request->user(),
            $branch
        );

        Gate::authorize('delete', $branch);

        $this->branchService->deleteBranch(
            $request->user(),
            $branch->id
        );

        return redirect()
            ->route('admin.branches.index')
            ->with('success', 'Branch archived successfully.');
    }

    /**
     * Get restaurants accessible to the authenticated user.
     */
    private function accessibleRestaurants(User $user): Collection
    {
        $query = Restaurant::query()->orderBy('name');

        if ($user->hasRole('super_admin')) {
            return $query->get(['id', 'name']);
        }

        if ($user->hasRole('restaurant_admin')) {
            return $query
                ->where('id', $user->restaurant_id)
                ->get(['id', 'name']);
        }

        return collect();
    }
}