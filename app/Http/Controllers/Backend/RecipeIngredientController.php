<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecipeIngredientRequest;
use App\Http\Requests\UpdateRecipeIngredientRequest;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Requests\UpdateRecipeIngredientRequest as RequestsUpdateRecipeIngredientRequest;
use App\Services\Contracts\RecipeIngredientServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RecipeIngredientController extends Controller
{
    public function __construct(
        protected RecipeIngredientServiceInterface $recipeIngredientService
    ) {}

    /**
     * Display recipe ingredients.
     */
    public function index(Recipe $recipe): View
    {
        Gate::authorize(
            'viewAny',
            [RecipeIngredient::class, $recipe]
        );

        $ingredients = $this->recipeIngredientService
            ->getIngredients(
                $this->getRestaurantId(),
                $recipe->id
            );

        return view('backend.recipe-ingredients.index', compact(
            'recipe',
            'ingredients'
        ));
    }

    /**
     * Show create form.
     */
    public function create(Recipe $recipe): View
    {
        Gate::authorize(
            'create',
            [RecipeIngredient::class, $recipe]
        );

        return view('backend.recipe-ingredients.create', compact(
            'recipe'
        ));
    }

    /**
     * Store a new recipe ingredient.
     */
    public function store(
        StoreRecipeIngredientRequest $request,
        Recipe $recipe
    ): RedirectResponse {
        Gate::authorize(
            'create',
            [RecipeIngredient::class, $recipe]
        );

        $this->recipeIngredientService->addIngredient(
            $this->getRestaurantId(),
            $recipe->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.recipes.ingredients.index', $recipe)
            ->with('success', 'Recipe ingredient added successfully.');
    }

    /**
     * Show edit form.
     */
    public function edit(
        Recipe $recipe,
        RecipeIngredient $ingredient
    ): View|RedirectResponse {
        $this->ensureIngredientBelongsToRecipe(
            $recipe,
            $ingredient
        );

        Gate::authorize('update', $ingredient);

        if ($recipe->status === 'active') {
            return redirect()
                ->route('admin.recipes.show', $recipe)
                ->with(
                    'error',
                    'Active recipes cannot be edited. Create a new version instead.'
                );
        }

        $ingredient = $this->recipeIngredientService->getIngredient(
            $this->getRestaurantId(),
            $recipe->id,
            $ingredient->id
        );

        return view('backend.recipe-ingredients.edit', compact(
            'recipe',
            'ingredient'
        ));
    }

    /**
     * Update recipe ingredient.
     */
    public function update(
        RequestsUpdateRecipeIngredientRequest $request,
        Recipe $recipe,
        RecipeIngredient $ingredient
    ): RedirectResponse {
        $this->ensureIngredientBelongsToRecipe(
            $recipe,
            $ingredient
        );

        Gate::authorize('update', $ingredient);

        $this->recipeIngredientService->updateIngredient(
            $this->getRestaurantId(),
            $recipe->id,
            $ingredient->id,
            $request->validated()
        );

        return redirect()
            ->route('admin.recipes.ingredients.index', $recipe)
            ->with('success', 'Recipe ingredient updated successfully.');
    }

    /**
     * Delete recipe ingredient.
     */
    public function destroy(
        Recipe $recipe,
        RecipeIngredient $ingredient
    ): RedirectResponse {
        $this->ensureIngredientBelongsToRecipe(
            $recipe,
            $ingredient
        );

        Gate::authorize('delete', $ingredient);

        $this->recipeIngredientService->removeIngredient(
            $this->getRestaurantId(),
            $recipe->id,
            $ingredient->id
        );

        return redirect()
            ->route('admin.recipes.ingredients.index', $recipe)
            ->with('success', 'Recipe ingredient removed successfully.');
    }

    /**
     * Ensure ingredient belongs to the current recipe.
     */
    private function ensureIngredientBelongsToRecipe(
        Recipe $recipe,
        RecipeIngredient $ingredient
    ): void {
        abort_unless(
            $ingredient->recipe_id === $recipe->id,
            404
        );
    }

    /**
     * Resolve current restaurant context.
     */
    private function getRestaurantId(): int
    {
        $user = auth()->user();

        abort_unless($user, 401);

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            if (!$restaurantId) {
                abort(
                    403,
                    'Please select a restaurant before managing recipe ingredients.'
                );
            }

            $exists = \App\Models\Restaurant::query()
                ->whereKey($restaurantId)
                ->exists();

            if (!$exists) {
                session()->forget('selected_restaurant_id');

                abort(403, 'Selected restaurant does not exist.');
            }

            return (int) $restaurantId;
        }

        if ($user->hasRole('restaurant_admin')) {
            abort_unless(
                $user->restaurant_id,
                403,
                'Your account has not been assigned to a restaurant.'
            );

            return (int) $user->restaurant_id;
        }

        abort(403, 'You are not authorized to manage recipe ingredients.');
    }
}
