<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\CategoryFilterRequest;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\Contracts\CategoryServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryServiceInterface $categoryService
    ) {}

    private function getRestaurantId(): int
    {
        $user = Auth::user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_if(!$restaurantId, 403, 'Please select a restaurant first.');

            return (int) $restaurantId;
        }

        abort_if(!$user->restaurant_id, 403);

        return (int) $user->restaurant_id;
    }

    public function index(CategoryFilterRequest $request): View
    {
        Gate::authorize('viewAny', Category::class);

        $restaurantId = $this->getRestaurantId();
        $filters = $request->validated();

        $categories = $this->categoryService->getCategories(
            $restaurantId,
            $filters
        );

        return view('backend.categories.index', compact(
            'categories',
            'filters'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        $parentCategories = $this->categoryService->getParentCategories(
            $this->getRestaurantId()
        );

        return view('backend.categories.create', compact(
            'parentCategories'
        ));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $restaurantId = $this->getRestaurantId();
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('categories', 'public');
        }

        try {
            $this->categoryService->createCategory(
                $restaurantId,
                $data
            );
        } catch (\Throwable $exception) {
            if (!empty($data['image'])) {
                Storage::disk('public')->delete($data['image']);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function show(int $category): View
    {
        $category = $this->categoryService->getCategory(
            $this->getRestaurantId(),
            $category
        );

        Gate::authorize('view', $category);

        return view('backend.categories.show', compact('category'));
    }

    public function edit(int $category): View
    {
        $restaurantId = $this->getRestaurantId();

        $category = $this->categoryService->getCategory(
            $restaurantId,
            $category
        );

        Gate::authorize('update', $category);

        $parentCategories = $this->categoryService->getParentCategories(
            $restaurantId,
            $category->id
        );

        return view('backend.categories.edit', compact(
            'category',
            'parentCategories'
        ));
    }

    public function update(
        UpdateCategoryRequest $request,
        int $category
    ): RedirectResponse {
        $restaurantId = $this->getRestaurantId();

        $existingCategory = $this->categoryService->getCategory(
            $restaurantId,
            $category
        );

        Gate::authorize('update', $existingCategory);

        $data = $request->validated();
        $oldImage = $existingCategory->image;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $request->file('image')
                ->store('categories', 'public');

            $data['image'] = $newImage;
        }

        try {
            $this->categoryService->updateCategory(
                $restaurantId,
                $category,
                $data
            );
        } catch (\Throwable $exception) {
            if ($newImage) {
                Storage::disk('public')->delete($newImage);
            }

            throw $exception;
        }

        if ($newImage && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(int $category): RedirectResponse
    {
        $restaurantId = $this->getRestaurantId();

        $existingCategory = $this->categoryService->getCategory(
            $restaurantId,
            $category
        );

        Gate::authorize('delete', $existingCategory);

        $image = $existingCategory->image;

        $this->categoryService->deleteCategory(
            $restaurantId,
            $category
        );

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category deleted successfully.');
    }
}