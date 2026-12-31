<?php

namespace App\Repositories\Contracts;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    public function paginate(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findById(
        int $restaurantId,
        int $productId
    ): Product;

    public function create(array $data): Product;

    public function update(
        int $restaurantId,
        int $productId,
        array $data
    ): Product;

    public function delete(
        int $restaurantId,
        int $productId
    ): bool;

    public function skuExists(
        int $restaurantId,
        string $sku,
        ?int $ignoreId = null
    ): bool;
}
