<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\BranchTaxRate\BranchTaxRateFilterRequest;
use App\Http\Requests\BranchTaxRate\StoreBranchTaxRateRequest;
use App\Http\Requests\BranchTaxRate\UpdateBranchTaxRateRequest;
use App\Models\Branch;
use App\Models\BranchTaxRate;
use App\Models\Restaurant;
use App\Services\Interfaces\BranchTaxRateServiceInterface;
use App\Services\Interfaces\TaxRateServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BranchTaxRateController extends Controller
{
    public function __construct(
        protected BranchTaxRateServiceInterface $branchTaxRateService,
        protected TaxRateServiceInterface $taxRateService
    ) {
    }

    public function index(
        BranchTaxRateFilterRequest $request,
        int $taxRate
    ): View {
        Gate::authorize('viewAny', BranchTaxRate::class);

        $restaurantId = $this->getRestaurantId();

        $taxRate = $this->taxRateService->getTaxRate(
            $request->user(),
            $restaurantId,
            $taxRate
        );

        Gate::authorize('view', $taxRate);

        $filters = $request->validated();

        $assignments = $this->branchTaxRateService->getAssignments(
            $request->user(),
            $restaurantId,
            $taxRate->id,
            $filters,
            (int) ($filters['per_page'] ?? 10)
        );

        return view('backend.branch-tax-rates.index', compact(
            'taxRate',
            'assignments'
        ));
    }

    public function create(int $taxRate): View
    {
        Gate::authorize('create', BranchTaxRate::class);

        $restaurantId = $this->getRestaurantId();

        $taxRate = $this->taxRateService->getTaxRate(
            auth()->user(),
            $restaurantId,
            $taxRate
        );

        Gate::authorize('view', $taxRate);

        $branches = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('backend.branch-tax-rates.create', compact(
            'taxRate',
            'branches'
        ));
    }

    public function store(
        StoreBranchTaxRateRequest $request,
        int $taxRate
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $taxRate = $this->taxRateService->getTaxRate(
            $request->user(),
            $restaurantId,
            $taxRate
        );

        Gate::authorize('create', BranchTaxRate::class);

        $data = $request->validated();

        // The tax rate comes from the URL, not user input.
        $data['tax_rate_id'] = $taxRate->id;

        $this->branchTaxRateService->createAssignment(
            $request->user(),
            $restaurantId,
            $data
        );

        return redirect()
            ->route('admin.tax-rates.show', $taxRate->id)
            ->with('success', 'Tax rate assigned to branch successfully.');
    }

    public function edit(int $assignment): View
    {
        $restaurantId = $this->getRestaurantId();

        $assignment = $this->branchTaxRateService->getAssignment(
            auth()->user(),
            $restaurantId,
            $assignment
        );

        Gate::authorize('update', $assignment);

        $taxRate = $assignment->taxRate;

        return view('backend.branch-tax-rates.edit', compact(
            'assignment',
            'taxRate'
        ));
    }

    public function update(
        UpdateBranchTaxRateRequest $request,
        int $assignment
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $currentAssignment = $this->branchTaxRateService->getAssignment(
            $request->user(),
            $restaurantId,
            $assignment
        );

        Gate::authorize('update', $currentAssignment);

        $this->branchTaxRateService->updateAssignment(
            $request->user(),
            $restaurantId,
            $assignment,
            $request->validated()
        );

        return redirect()
            ->route('admin.tax-rates.show', $currentAssignment->tax_rate_id)
            ->with('success', 'Branch tax assignment updated successfully.');
    }

    public function destroy(int $assignment): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $currentAssignment = $this->branchTaxRateService->getAssignment(
            auth()->user(),
            $restaurantId,
            $assignment
        );

        Gate::authorize('delete', $currentAssignment);

        $taxRateId = $currentAssignment->tax_rate_id;

        $this->branchTaxRateService->deleteAssignment(
            auth()->user(),
            $restaurantId,
            $assignment
        );

        return redirect()
            ->route('admin.tax-rates.show', $taxRateId)
            ->with('success', 'Branch tax assignment removed successfully.');
    }

    private function getRestaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(
                !$restaurantId,
                403,
                'Please select a restaurant first.'
            );

            $restaurant = Restaurant::query()
                ->whereKey($restaurantId)
                ->where('status', 'active')
                ->first();

            abort_if(!$restaurant, 404, 'Selected restaurant not found.');

            return (int) $restaurant->id;
        }

        abort_if(!$user->restaurant_id, 403, 'Restaurant not assigned.');

        $restaurant = Restaurant::query()
            ->whereKey($user->restaurant_id)
            ->where('status', 'active')
            ->first();

        abort_if(!$restaurant, 404, 'Restaurant not found.');

        return (int) $restaurant->id;
    }
}
