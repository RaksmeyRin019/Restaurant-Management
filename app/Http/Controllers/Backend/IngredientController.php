<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIngredientRequest;
use App\Http\Requests\UpdateIngredientRequest;
use App\Models\Ingredient;
use App\Services\Contracts\IngredientServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function __construct(
        protected IngredientServiceInterface $ingredientService
    ) {}

    /**
     * Display ingredient list.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ingredient::class);

        $filters = $request->only(['search']);

        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            100
        );

        $ingredients = $this->ingredientService->getIngredients(
            $filters,
            $perPage
        );

        return view(
            'backend.ingredients.index',
            compact('ingredients', 'filters')
        );
    }

    /**
     * Show create ingredient form.
     */
    public function create(): View
    {
        Gate::authorize('create', Ingredient::class);

        return view('backend.ingredients.create');
    }

    /**
     * Store new ingredient.
     */
    public function store(
        StoreIngredientRequest $request
    ): RedirectResponse {
        Gate::authorize('create', Ingredient::class);

        $this->ingredientService->createIngredient(
            $request->validated()
        );

        return redirect()
            ->route('admin.ingredients.index')
            ->with('success', 'Ingredient created successfully.');
    }

    /**
     * Show ingredient details.
     */
    public function show(int $ingredient): View
    {
        $ingredient = $this->ingredientService->getIngredient(
            $ingredient
        );

        Gate::authorize('view', $ingredient);

        return view(
            'backend.ingredients.show',
            compact('ingredient')
        );
    }

    /**
     * Show edit ingredient form.
     */
    public function edit(int $ingredient): View
    {
        $ingredient = $this->ingredientService->getIngredient(
            $ingredient
        );

        Gate::authorize('update', $ingredient);

        return view(
            'backend.ingredients.edit',
            compact('ingredient')
        );
    }

    /**
     * Update ingredient.
     */
    public function update(
        UpdateIngredientRequest $request,
        int $ingredient
    ): RedirectResponse {
        $ingredient = $this->ingredientService->getIngredient(
            $ingredient
        );

        Gate::authorize('update', $ingredient);

        $this->ingredientService->updateIngredient(
            $ingredient->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.ingredients.index')
            ->with('success', 'Ingredient updated successfully.');
    }

    /**
     * Delete ingredient.
     */
    public function destroy(int $ingredient): RedirectResponse
    {
        $ingredient = $this->ingredientService->getIngredient(
            $ingredient
        );

        Gate::authorize('delete', $ingredient);

        $this->ingredientService->deleteIngredient(
            $ingredient->id
        );

        return redirect()
            ->route('admin.ingredients.index')
            ->with('success', 'Ingredient deleted successfully.');
    }
}
