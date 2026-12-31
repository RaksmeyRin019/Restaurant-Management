<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUnitConversionRequest;
use App\Http\Requests\UpdateUnitConversionRequest;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Services\Contracts\UnitConversionServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UnitConversionController extends Controller
{
    public function __construct(
        protected UnitConversionServiceInterface $conversionService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', UnitConversion::class);

        $filters = [
            'search' => $request->input('search'),
            'from_unit_id' => $request->input('from_unit_id'),
            'to_unit_id' => $request->input('to_unit_id'),
        ];

        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $conversions = $this->conversionService->getConversions(
            $filters,
            $perPage
        );

        $units = Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view(
            'backend.unit-conversions.index',
            compact('conversions', 'units', 'filters')
        );
    }

    public function create(): View
    {
        Gate::authorize('create', UnitConversion::class);

        $units = Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view(
            'backend.unit-conversions.create',
            compact('units')
        );
    }

    public function store(
        StoreUnitConversionRequest $request
    ): RedirectResponse {
        Gate::authorize('create', UnitConversion::class);

        $this->conversionService->createConversion(
            $request->validated()
        );

        return redirect()
            ->route('admin.unit-conversions.index')
            ->with('success', 'Unit conversion created successfully.');
    }

    public function show(int $unit_conversion): View
    {
        $conversion = $this->conversionService->getConversion(
            $unit_conversion
        );

        Gate::authorize('view', $conversion);

        return view(
            'backend.unit-conversions.show',
            compact('conversion')
        );
    }

    public function edit(int $unit_conversion): View
    {
        $conversion = $this->conversionService->getConversion(
            $unit_conversion
        );

        Gate::authorize('update', $conversion);

        $units = Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Keep the currently selected units available in the edit form,
        // even if they have since become inactive.
        $units = $units->merge(
            collect([
                $conversion->fromUnit,
                $conversion->toUnit,
            ])->filter()
        )->unique('id')->sortBy('name')->values();

        return view(
            'backend.unit-conversions.edit',
            compact('conversion', 'units')
        );
    }

    public function update(
        UpdateUnitConversionRequest $request,
        int $unit_conversion
    ): RedirectResponse {
        $conversion = $this->conversionService->getConversion(
            $unit_conversion
        );

        Gate::authorize('update', $conversion);

        $this->conversionService->updateConversion(
            $unit_conversion,
            $request->validated()
        );

        return redirect()
            ->route('admin.unit-conversions.index')
            ->with('success', 'Unit conversion updated successfully.');
    }

    public function destroy(int $unit_conversion): RedirectResponse
    {
        $conversion = $this->conversionService->getConversion(
            $unit_conversion
        );

        Gate::authorize('delete', $conversion);

        $this->conversionService->deleteConversion(
            $unit_conversion
        );

        return redirect()
            ->route('admin.unit-conversions.index')
            ->with('success', 'Unit conversion deleted successfully.');
    }
}
