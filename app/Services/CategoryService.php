<?php

namespace App\Services;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Services\Contracts\CategoryServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryService implements CategoryServiceInterface
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository
    ) {}

    public function getCategories(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->categoryRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getCategory(
        int $restaurantId,
        int $categoryId
    ): Category {
        return $this->categoryRepository->findById(
            $restaurantId,
            $categoryId
        );
    }

    public function getParentCategories(
        int $restaurantId,
        ?int $exceptId = null
    ) {
        return $this->categoryRepository->getParentCategories(
            $restaurantId,
            $exceptId
        );
    }

    public function createCategory(
        int $restaurantId,
        array $data
    ): Category {
        $data['name'] = trim($data['name']);

        $parentId = $data['parent_id'] ?? null;

        $this->validateParentCategory(
            $restaurantId,
            $parentId
        );

        $this->validateCategoryName(
            $restaurantId,
            $data['name'],
            $parentId
        );

        $data['restaurant_id'] = $restaurantId;
        $data['parent_id'] = $parentId;

        return DB::transaction(function () use ($data) {
            return $this->categoryRepository->create($data);
        });
    }

    public function updateCategory(
        int $restaurantId,
        int $categoryId,
        array $data
    ): Category {
        $category = $this->categoryRepository->findById(
            $restaurantId,
            $categoryId
        );

        $data['name'] = trim($data['name']);

        $parentId = $data['parent_id'] ?? null;

        $this->validateParentCategory(
            $restaurantId,
            $parentId,
            $category->id
        );

        $this->validateCategoryName(
            $restaurantId,
            $data['name'],
            $parentId,
            $category->id
        );

        unset($data['restaurant_id']);

        $data['parent_id'] = $parentId;

        return DB::transaction(function () use ($category, $data) {
            return $this->categoryRepository->update(
                $category,
                $data
            );
        });
    }

    public function deleteCategory(
        int $restaurantId,
        int $categoryId
    ): bool {
        $category = $this->categoryRepository->findById(
            $restaurantId,
            $categoryId
        );

        if ($this->categoryRepository->hasProducts($category)) {
            throw ValidationException::withMessages([
                'category' => 'This category cannot be deleted because products are associated with it.',
            ]);
        }

        if ($this->categoryRepository->hasChildren($category)) {
            throw ValidationException::withMessages([
                'category' => 'Please delete or move the child categories before deleting this category.',
            ]);
        }

        return DB::transaction(function () use ($category) {
            return $this->categoryRepository->delete($category);
        });
    }

    private function validateCategoryName(
        int $restaurantId,
        string $name,
        ?int $parentId,
        ?int $exceptId = null
    ): void {
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Category name is required.',
            ]);
        }

        if ($this->categoryRepository->categoryNameExists(
            $restaurantId,
            $name,
            $parentId,
            $exceptId
        )) {
            throw ValidationException::withMessages([
                'name' => 'A category with this name already exists under the selected parent.',
            ]);
        }
    }

    private function validateParentCategory(
        int $restaurantId,
        ?int $parentId,
        ?int $categoryId = null
    ): void {
        if ($parentId === null) {
            return;
        }

        $parent = $this->categoryRepository->findById(
            $restaurantId,
            $parentId
        );

        if (!$parent->is_active) {
            throw ValidationException::withMessages([
                'parent_id' => 'The selected parent category is inactive.',
            ]);
        }

        if ($categoryId === null) {
            return;
        }

        if ($parentId === $categoryId) {
            throw ValidationException::withMessages([
                'parent_id' => 'A category cannot be its own parent.',
            ]);
        }

        $currentParent = $parent;

        while ($currentParent !== null) {
            if ($currentParent->id === $categoryId) {
                throw ValidationException::withMessages([
                    'parent_id' => 'This selection would create a circular category hierarchy.',
                ]);
            }

            $currentParent = $currentParent->parent;
        }
    }
}
