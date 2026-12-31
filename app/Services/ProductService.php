<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\Contracts\ProductServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductService implements ProductServiceInterface
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository
    ) {}

    public function getProducts(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->productRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getProduct(
        int $restaurantId,
        int $productId
    ): Product {
        return $this->productRepository->findById(
            $restaurantId,
            $productId
        );
    }

    public function createProduct(
        int $restaurantId,
        array $data
    ): Product {
        $this->validateCategory(
            $restaurantId,
            $data['category_id'] ?? null
        );

        $sku = trim($data['sku']);

        if ($this->productRepository->skuExists($restaurantId, $sku)) {
            throw ValidationException::withMessages([
                'sku' => 'This SKU already exists in this restaurant.',
            ]);
        }

        $data['restaurant_id'] = $restaurantId;
        $data['sku'] = $sku;

        return DB::transaction(function () use ($data) {
            return $this->productRepository->create($data);
        });
    }

    public function updateProduct(
        int $restaurantId,
        int $productId,
        array $data
    ): Product {
        $product = $this->productRepository->findById(
            $restaurantId,
            $productId
        );

        $this->validateCategory(
            $restaurantId,
            $data['category_id'] ?? null
        );

        if (isset($data['sku'])) {
            $sku = trim($data['sku']);

            if (
                $this->productRepository->skuExists(
                    $restaurantId,
                    $sku,
                    $productId
                )
            ) {
                throw ValidationException::withMessages([
                    'sku' => 'This SKU already exists in this restaurant.',
                ]);
            }

            $data['sku'] = $sku;
        }

        unset($data['restaurant_id']);

        return DB::transaction(function () use (
            $restaurantId,
            $productId,
            $data
        ) {
            return $this->productRepository->update(
                $restaurantId,
                $productId,
                $data
            );
        });
    }

    public function deleteProduct(
        int $restaurantId,
        int $productId
    ): bool {
        $this->productRepository->findById(
            $restaurantId,
            $productId
        );

        return DB::transaction(function () use (
            $restaurantId,
            $productId
        ) {
            return $this->productRepository->delete(
                $restaurantId,
                $productId
            );
        });
    }

    private function validateCategory(
        int $restaurantId,
        ?int $categoryId
    ): void {
        if ($categoryId === null) {
            return;
        }

        $category = Category::query()
            ->where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->find($categoryId);

        if (!$category) {
            throw ValidationException::withMessages([
                'category_id' => 'The selected category is invalid, inactive, or belongs to another restaurant.',
            ]);
        }
    }
}
