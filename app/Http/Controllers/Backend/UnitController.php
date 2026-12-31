<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Models\Unit;
use App\Services\Contracts\UnitServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function __construct(
        protected UnitServiceInterface $unitService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Unit::class);

        $filters = [
            'search' => $request->input('search'),
            'unit_type' => $request->input('unit_type'),
            'is_active' => $request->input('is_active'),
        ];

        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $units = $this->unitService->getUnits(
            $filters,
            $perPage
        );

        return view('backend.units.index', compact('units', 'filters'));
    }

    public function create(): View
    {
        Gate::authorize('create', Unit::class);

        return view('backend.units.create');
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        Gate::authorize('create', Unit::class);

        $this->unitService->createUnit($request->validated());

        return redirect()
            ->route('admin.units.index')
            ->with('success', 'Unit created successfully.');
    }

    public function show(int $unit): View
    {
        $unit = $this->unitService->getUnit($unit);

        Gate::authorize('view', $unit);

        return view('backend.units.show', compact('unit'));
    }

    public function edit(int $unit): View
    {
        $unit = $this->unitService->getUnit($unit);

        Gate::authorize('update', $unit);

        return view('backend.units.edit', compact('unit'));
    }

    public function update(
        UpdateUnitRequest $request,
        int $unit
    ): RedirectResponse {
        $unitModel = $this->unitService->getUnit($unit);

        Gate::authorize('update', $unitModel);

        $this->unitService->updateUnit(
            $unit,
            $request->validated()
        );

        return redirect()
            ->route('admin.units.index')
            ->with('success', 'Unit updated successfully.');
    }

    public function destroy(int $unit): RedirectResponse
    {
        $unitModel = $this->unitService->getUnit($unit);

        Gate::authorize('delete', $unitModel);

        $this->unitService->deleteUnit($unit);

        return redirect()
            ->route('admin.units.index')
            ->with('success', 'Unit deleted successfully.');
    }
}
