<?php

namespace App\Services\Contracts;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductServiceInterface
{
    public function getProducts(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function getProduct(
        int $restaurantId,
        int $productId
    ): Product;

    public function createProduct(
        int $restaurantId,
        array $data
    ): Product;

    public function updateProduct(
        int $restaurantId,
        int $productId,
        array $data
    ): Product;

    public function deleteProduct(
        int $restaurantId,
        int $productId
    ): bool;
}
