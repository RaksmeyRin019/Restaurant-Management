<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\UpdateBranchRequest;
use App\Models\Branch;
use App\Services\Contracts\BranchServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BranchSettingsController extends Controller
{
    public function __construct(
        protected BranchServiceInterface $branchService
    ) {}

    /**
     * Display accessible branches for settings.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Branch::class);

        $branches = $this->branchService->getBranches(
            $request->user(),
            [
                'search' => $request->input('search'),
                'status' => $request->input('status'),
            ],
            20
        );

        return view('backend.settings.branches.index', compact(
            'branches'
        ));
    }

    /**
     * Display settings for a specific branch.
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

        return view('backend.settings.branches.edit', compact(
            'branch'
        ));
    }

    /**
     * Update branch settings.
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

        $this->branchService->updateBranch(
            $request->user(),
            $branch->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.branch-settings.edit', $branch->id)
            ->with('success', 'Branch settings updated successfully.');
    }
}
