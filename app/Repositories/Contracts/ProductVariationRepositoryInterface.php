<?php

namespace App\Repositories\Contracts;

use App\Models\ProductVariation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductVariationRepositoryInterface
{
    public function paginate(
        int $productId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $productId,
        int $variationId
    ): ProductVariation;

    public function create(array $data): ProductVariation;

    public function update(
        int $productId,
        int $variationId,
        array $data
    ): ProductVariation;

    public function delete(
        int $productId,
        int $variationId
    ): bool;

    public function skuExists(
        int $productId,
        string $sku,
        ?int $ignoreId = null
    ): bool;

    public function hasDefaultVariation(
        int $productId,
        ?int $ignoreId = null
    ): bool;

    public function clearDefaultVariations(
        int $productId,
        ?int $ignoreId = null
    ): void;
}
