<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaxRate\StoreTaxRateRequest;
use App\Http\Requests\TaxRate\UpdateTaxRateRequest;
use App\Http\Requests\TaxRate\TaxRateFilterRequest;
use App\Models\Restaurant;
use App\Models\TaxRate;
use App\Services\Interfaces\TaxRateServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaxRateController extends Controller
{
    public function __construct(
        protected TaxRateServiceInterface $taxRateService
    ) {}

    public function index(TaxRateFilterRequest $request): View
    {
        Gate::authorize('viewAny', TaxRate::class);

        $restaurantId = $this->getRestaurantId();
        $filters = $request->validated();

        $taxRates = $this->taxRateService->getTaxRates(
            $request->user(),
            $restaurantId,
            $filters,
            (int) ($filters['per_page'] ?? 10)
        );

        return view('backend.tax-rates.index', compact('taxRates'));
    }

    public function create(): View
    {
        Gate::authorize('create', TaxRate::class);

        return view('backend.tax-rates.create');
    }

    public function store(StoreTaxRateRequest $request): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $this->taxRateService->createTaxRate(
            $request->user(),
            $restaurantId,
            $request->validated()
        );

        return redirect()
            ->route('admin.tax-rates.index')
            ->with('success', 'Tax rate created successfully.');
    }

    public function show(int $taxRate): View
    {
        $restaurantId = $this->getRestaurantId();

        $taxRate = $this->taxRateService->getTaxRate(
            request()->user(),
            $restaurantId,
            $taxRate
        );

        Gate::authorize('view', $taxRate);

        return view('backend.tax-rates.show', compact('taxRate'));
    }

    public function edit(int $taxRate): View
    {
        $restaurantId = $this->getRestaurantId();

        $taxRate = $this->taxRateService->getTaxRate(
            request()->user(),
            $restaurantId,
            $taxRate
        );

        Gate::authorize('update', $taxRate);

        return view('backend.tax-rates.edit', compact('taxRate'));
    }

    public function update(
        UpdateTaxRateRequest $request,
        int $taxRate
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        // Retrieve the existing tax rate first.
        $existingTaxRate = $this->taxRateService->getTaxRate(
            $request->user(),
            $restaurantId,
            $taxRate
        );

        // Authorize before modifying anything.
        Gate::authorize('update', $existingTaxRate);

        // Perform the update only after authorization succeeds.
        $this->taxRateService->updateTaxRate(
            $request->user(),
            $restaurantId,
            $existingTaxRate->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.tax-rates.index')
            ->with('success', 'Tax rate updated successfully.');
    }

    public function destroy(int $taxRate): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $taxRate = $this->taxRateService->getTaxRate(
            request()->user(),
            $restaurantId,
            $taxRate
        );

        Gate::authorize('delete', $taxRate);

        $this->taxRateService->deleteTaxRate(
            request()->user(),
            $restaurantId,
            $taxRate->id
        );

        return redirect()
            ->route('admin.tax-rates.index')
            ->with('success', 'Tax rate deleted successfully.');
    }

    private function getRestaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(!$restaurantId, 403, 'Please select a restaurant first.');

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
