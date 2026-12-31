<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Unit;
use App\Services\Contracts\RecipeServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RecipeController extends Controller
{
    public function __construct(
        protected RecipeServiceInterface $recipeService
    ) {}

    /**
     * Display recipes.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Recipe::class);

        $restaurantId = $this->getRestaurantId($request);

        $filters = $request->only([
            'search',
            'product_id',
            'branch_id',
            'status',
        ]);

        $recipes = $this->recipeService->getRecipes(
            $restaurantId,
            $filters,
            10
        );

        return view('backend.recipes.index', compact(
            'recipes',
            'filters'
        ));
    }

    /**
     * Show create form.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Recipe::class);

        $restaurantId = $this->getRestaurantId($request);

        $products = Product::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $branches = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $units = Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('backend.recipes.create', compact(
            'products',
            'branches',
            'units'
        ));
    }

    /**
     * Store a new recipe.
     */
    public function store(StoreRecipeRequest $request): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId($request);

        $recipe = $this->recipeService->createRecipe(
            $restaurantId,
            $request->validated()
        );

        return redirect()
            ->route('admin.recipes.show', $recipe->id)
            ->with('success', 'Recipe created successfully.');
    }

    /**
     * Display recipe details.
     */
    public function show(Request $request, int $recipe): View
    {
        $recipe = $this->recipeService->getRecipe(
            $this->getRestaurantId($request),
            $recipe
        );

        Gate::authorize('view', $recipe);

        $recipe->load([
            'product',
            'branch',
            'yieldUnit',
            'ingredients.ingredient',
            'ingredients.unit',
        ]);

        return view('backend.recipes.show', compact('recipe'));
    }

    /**
     * Show edit form.
     */
    public function edit(Request $request, int $recipe): View|RedirectResponse
    {
        $recipe = $this->recipeService->getRecipe(
            $this->getRestaurantId($request),
            $recipe
        );

        Gate::authorize('update', $recipe);

        if ($recipe->status === 'active') {
            return redirect()
                ->route('admin.recipes.show', $recipe->id)
                ->with('error', 'Active recipes cannot be edited. Create a new version instead.');
        }

        $units = Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('backend.recipes.edit', compact(
            'recipe',
            'units'
        ));
    }

    /**
     * Update recipe.
     */
    public function update(
        UpdateRecipeRequest $request,
        int $recipe
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId($request);

        $currentRecipe = $this->recipeService->getRecipe(
            $restaurantId,
            $recipe
        );

        Gate::authorize('update', $currentRecipe);

        $this->recipeService->updateRecipe(
            $restaurantId,
            $recipe,
            $request->validated()
        );

        return redirect()
            ->route('admin.recipes.show', $recipe)
            ->with('success', 'Recipe updated successfully.');
    }

    /**
     * Delete recipe.
     */
    public function destroy(
        Request $request,
        int $recipe
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId($request);

        $currentRecipe = $this->recipeService->getRecipe(
            $restaurantId,
            $recipe
        );

        Gate::authorize('delete', $currentRecipe);

        $this->recipeService->deleteRecipe(
            $restaurantId,
            $recipe
        );

        return redirect()
            ->route('admin.recipes.index')
            ->with('success', 'Recipe deleted successfully.');
    }

    /**
     * Create a new recipe version.
     */
    public function newVersion(
        Request $request,
        int $recipe
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId($request);

        $currentRecipe = $this->recipeService->getRecipe(
            $restaurantId,
            $recipe
        );

        Gate::authorize('create', [Recipe::class, $currentRecipe->product]);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'yield_quantity' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'yield_unit_id' => ['sometimes', 'required', 'integer', 'exists:units,id'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $newRecipe = $this->recipeService->createNewVersion(
            $restaurantId,
            $recipe,
            $data
        );

        return redirect()
            ->route('admin.recipes.show', $newRecipe->id)
            ->with('success', 'New recipe version created successfully.');
    }

    /**
     * Activate recipe.
     */
    public function activate(
        Request $request,
        int $recipe
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId($request);

        $currentRecipe = $this->recipeService->getRecipe(
            $restaurantId,
            $recipe
        );

        Gate::authorize('update', $currentRecipe);

        $this->recipeService->activateRecipe(
            $restaurantId,
            $recipe
        );

        return redirect()
            ->route('admin.recipes.show', $recipe)
            ->with('success', 'Recipe activated successfully.');
    }

    /**
     * Deactivate recipe.
     */
    public function deactivate(
        Request $request,
        int $recipe
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId($request);

        $currentRecipe = $this->recipeService->getRecipe(
            $restaurantId,
            $recipe
        );

        Gate::authorize('update', $currentRecipe);

        $this->recipeService->deactivateRecipe(
            $restaurantId,
            $recipe
        );

        return redirect()
            ->route('admin.recipes.show', $recipe)
            ->with('success', 'Recipe deactivated successfully.');
    }

    /**
     * Get authenticated user's restaurant ID.
     */
    private function getRestaurantId(): int
    {
        $user = auth()->user();

        abort_unless($user, 401);

        // Super Admin uses the selected restaurant from session.
        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            if (!$restaurantId) {
                abort(
                    403,
                    'Please select a restaurant before managing recipes.'
                );
            }

            $restaurantExists = \App\Models\Restaurant::query()
                ->whereKey($restaurantId)
                ->exists();

            if (!$restaurantExists) {
                session()->forget('selected_restaurant_id');

                abort(
                    403,
                    'Selected restaurant does not exist. Please select another restaurant.'
                );
            }

            return (int) $restaurantId;
        }

        // Restaurant Admin uses their assigned restaurant.
        if ($user->hasRole('restaurant_admin')) {
            if (!$user->restaurant_id) {
                abort(
                    403,
                    'Your account has not been assigned to a restaurant.'
                );
            }

            return (int) $user->restaurant_id;
        }

        abort(403, 'You are not authorized to manage recipes.');
    }
}
