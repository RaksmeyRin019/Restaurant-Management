<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ReportFilterRequest;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Services\Contracts\ReportServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        protected ReportServiceInterface $reportService
    ) {}

    /**
     * Display reports and analytics.
     */
    public function index(ReportFilterRequest $request): View
    {
        $user = $request->user();

        abort_unless($user && $user->can('reports.view'), 403);

        $restaurantId = $this->restaurantId($user);

        $branchIds = $this->branchIds($user);

        $filters = $request->validated();

        // Default to the current month when no dates are supplied.
        if (
            empty($filters['start_date']) &&
            empty($filters['end_date'])
        ) {
            $filters['start_date'] = now()->startOfMonth()->toDateString();
            $filters['end_date'] = now()->toDateString();
        }

        // Validate the selected branch against the user's access.
        if (!empty($filters['branch_id'])) {
            $selectedBranchId = (int) $filters['branch_id'];

            $branchQuery = Branch::query()
                ->where('restaurant_id', $restaurantId)
                ->where('status', 'active')
                ->whereKey($selectedBranchId);

            if ($branchIds !== null) {
                $branchQuery->whereIn('id', $branchIds);
            }

            abort_unless($branchQuery->exists(), 403);

            // Narrow all reports to the selected accessible branch.
            $branchIds = [$selectedBranchId];
        }

        $reports = $this->reportService->getDashboardReports(
            $restaurantId,
            $branchIds,
            $filters
        );

        // Only show branches accessible to this user.
        $branchesQuery = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name');

        if ($branchIds !== null) {
            $branchesQuery->whereIn('id', $branchIds);
        }

        // Use the original accessible branch scope for the dropdown
        // even when a single branch is selected.
        $accessibleBranchIds = $this->branchIds($user);

        $branchesQuery = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name');

        if ($accessibleBranchIds !== null) {
            $branchesQuery->whereIn('id', $accessibleBranchIds);
        }

        $branches = $branchesQuery->get(['id', 'name']);

        return view('backend.reports.index', [
            'reports' => $reports,
            'branches' => $branches,
            'filters' => $filters,
            'restaurantId' => $restaurantId,
        ]);
    }

    /**
     * Resolve the restaurant available to the user.
     */
    private function restaurantId($user): int
    {
        if ($user->hasRole('super_admin')) {
            $selectedRestaurantId = session('selected_restaurant_id');

            abort_if(
                !$selectedRestaurantId,
                403,
                'Please select a restaurant before viewing reports.'
            );

            $restaurant = Restaurant::query()
                ->where('status', 'active')
                ->find($selectedRestaurantId);

            abort_if(!$restaurant, 403, 'Selected restaurant is unavailable.');

            return (int) $restaurant->id;
        }

        abort_if(
            !$user->restaurant_id,
            403,
            'Your account is not assigned to a restaurant.'
        );

        $restaurant = Restaurant::query()
            ->where('status', 'active')
            ->find($user->restaurant_id);

        abort_if(!$restaurant, 403, 'Your restaurant is unavailable.');

        return (int) $restaurant->id;
    }

    /**
     * Resolve accessible branch IDs.
     *
     * Null means all branches in the selected restaurant.
     * An empty array means no accessible branches.
     */
    private function branchIds($user): ?array
    {
        if (
            $user->hasRole('super_admin') ||
            $user->hasRole('restaurant_admin')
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
}
