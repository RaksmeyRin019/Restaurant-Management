<?php

namespace App\Repositories\Eloquent;

use App\Models\ProductVariation;
use App\Repositories\Contracts\ProductVariationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentProductVariationRepository implements ProductVariationRepositoryInterface
{
    public function paginate(
        int $productId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return ProductVariation::query()
            ->where('product_id', $productId)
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
                isset($filters['status']) && $filters['status'] !== '',
                fn (Builder $query) =>
                    $query->where('status', $filters['status'])
            )
            ->when(
                isset($filters['is_default']) && $filters['is_default'] !== '',
                fn (Builder $query) =>
                    $query->where('is_default', $filters['is_default'])
            )
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(
        int $productId,
        int $variationId
    ): ProductVariation {
        return ProductVariation::query()
            ->where('product_id', $productId)
            ->findOrFail($variationId);
    }

    public function create(array $data): ProductVariation
    {
        return ProductVariation::create($data);
    }

    public function update(
        int $productId,
        int $variationId,
        array $data
    ): ProductVariation {
        $variation = $this->findById(
            $productId,
            $variationId
        );

        $variation->update($data);

        return $variation->fresh();
    }

    public function delete(
        int $productId,
        int $variationId
    ): bool {
        $variation = $this->findById(
            $productId,
            $variationId
        );

        return (bool) $variation->delete();
    }

    public function skuExists(
        int $productId,
        string $sku,
        ?int $ignoreId = null
    ): bool {
        return ProductVariation::withTrashed()
            ->where('product_id', $productId)
            ->where('sku', $sku)
            ->when(
                $ignoreId !== null,
                fn (Builder $query) =>
                    $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    public function hasDefaultVariation(
        int $productId,
        ?int $ignoreId = null
    ): bool {
        return ProductVariation::query()
            ->where('product_id', $productId)
            ->where('is_default', true)
            ->when(
                $ignoreId !== null,
                fn (Builder $query) =>
                    $query->where('id', '!=', $ignoreId)
            )
            ->exists();
    }

    public function clearDefaultVariations(
        int $productId,
        ?int $ignoreId = null
    ): void {
        ProductVariation::query()
            ->where('product_id', $productId)
            ->where('is_default', true)
            ->when(
                $ignoreId !== null,
                fn (Builder $query) =>
                    $query->where('id', '!=', $ignoreId)
            )
            ->update([
                'is_default' => false,
            ]);
    }
}
