<?php

namespace App\Services\Contracts;

use App\Models\ProductVariation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductVariationServiceInterface
{
    public function getVariations(
        int $restaurantId,
        int $productId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getVariation(
        int $restaurantId,
        int $productId,
        int $variationId
    ): ProductVariation;

    public function createVariation(
        int $restaurantId,
        int $productId,
        array $data
    ): ProductVariation;

    public function updateVariation(
        int $restaurantId,
        int $productId,
        int $variationId,
        array $data
    ): ProductVariation;

    public function deleteVariation(
        int $restaurantId,
        int $productId,
        int $variationId
    ): bool;
}
