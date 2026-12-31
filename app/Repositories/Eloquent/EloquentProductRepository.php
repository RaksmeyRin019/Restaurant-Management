<?php

namespace App\Repositories\Eloquent;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentProductRepository implements ProductRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return Product::query()
            ->with(['category', 'variations'])
            ->where('restaurant_id', $restaurantId)
            ->when(
                !empty($filters['search']),
                function (Builder $query) use ($filters) {
                    $search = $filters['search'];

                    $query->where(function (Builder $subQuery) use ($search) {
                        $subQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                !empty($filters['category_id']),
                fn (Builder $query) =>
                    $query->where('category_id', $filters['category_id'])
            )
            ->when(
                !empty($filters['product_type']),
                fn (Builder $query) =>
                    $query->where('product_type', $filters['product_type'])
            )
            ->when(
                isset($filters['status']) && $filters['status'] !== '',
                fn (Builder $query) =>
                    $query->where('status', $filters['status'])
            )
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $restaurantId,
        int $productId
    ): Product {
        return Product::query()
            ->with([
                'category',
                'variations',
                'addOns',
                'branchProducts',
            ])
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($productId);
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(
        int $restaurantId,
        int $productId,
        array $data
    ): Product {
        $product = Product::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($productId);

        $product->update($data);

        return $product->fresh([
            'category',
            'variations',
            'addOns',
            'branchProducts',
        ]);
    }

    public function delete(
        int $restaurantId,
        int $productId
    ): bool {
        $product = Product::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($productId);

        return (bool) $product->delete();
    }

    public function skuExists(
        int $restaurantId,
        string $sku,
        ?int $ignoreId = null
    ): bool {
        return Product::withTrashed()
            ->where('restaurant_id', $restaurantId)
            ->where('sku', $sku)
            ->when(
                $ignoreId !== null,
                fn (Builder $query) =>
                    $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }
}