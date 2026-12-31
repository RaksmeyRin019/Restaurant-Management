<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Repositories\Contracts\ProductVariationRepositoryInterface;
use App\Services\Contracts\ProductVariationServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductVariationService implements ProductVariationServiceInterface
{
    public function __construct(
        protected ProductVariationRepositoryInterface $variationRepository
    ) {}

    public function getVariations(
        int $restaurantId,
        int $productId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            $productId
        );

        return $this->variationRepository->paginate(
            $productId,
            $filters,
            $perPage
        );
    }

    public function getVariation(
        int $restaurantId,
        int $productId,
        int $variationId
    ): ProductVariation {
        $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            $productId
        );

        return $this->variationRepository->findById(
            $productId,
            $variationId
        );
    }

    public function createVariation(
        int $restaurantId,
        int $productId,
        array $data
    ): ProductVariation {
        $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            $productId
        );

        $this->validateSku($productId, $data['sku'] ?? null);

        return DB::transaction(function () use (
            $productId,
            $data
        ) {
            if (!empty($data['is_default'])) {
                $this->variationRepository->clearDefaultVariations(
                    $productId
                );
            }

            $data['product_id'] = $productId;
            $data['sku'] = $this->normalizeSku($data['sku'] ?? null);

            return $this->variationRepository->create($data);
        });
    }

    public function updateVariation(
        int $restaurantId,
        int $productId,
        int $variationId,
        array $data
    ): ProductVariation {
        $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            $productId
        );

        $variation = $this->variationRepository->findById(
            $productId,
            $variationId
        );

        if (array_key_exists('sku', $data)) {
            $this->validateSku(
                $productId,
                $data['sku'],
                $variationId
            );

            $data['sku'] = $this->normalizeSku($data['sku']);
        }

        return DB::transaction(function () use (
            $productId,
            $variationId,
            $data
        ) {
            if (
                array_key_exists('is_default', $data)
                && $data['is_default']
            ) {
                $this->variationRepository->clearDefaultVariations(
                    $productId,
                    $variationId
                );
            }

            return $this->variationRepository->update(
                $productId,
                $variationId,
                $data
            );
        });
    }

    public function deleteVariation(
        int $restaurantId,
        int $productId,
        int $variationId
    ): bool {
        $this->ensureProductBelongsToRestaurant(
            $restaurantId,
            $productId
        );

        $variation = $this->variationRepository->findById(
            $productId,
            $variationId
        );

        $this->ensureVariationCanBeDeleted($variation);

        return $this->variationRepository->delete(
            $productId,
            $variationId
        );
    }

    private function ensureProductBelongsToRestaurant(
        int $restaurantId,
        int $productId
    ): void {
        Product::query()
            ->where('restaurant_id', $restaurantId)
            ->findOrFail($productId);
    }

    private function validateSku(
        int $productId,
        ?string $sku,
        ?int $ignoreId = null
    ): void {
        $sku = $this->normalizeSku($sku);

        if ($sku === null) {
            return;
        }

        if (
            $this->variationRepository->skuExists(
                $productId,
                $sku,
                $ignoreId
            )
        ) {
            throw ValidationException::withMessages([
                'sku' => 'This SKU already exists for this product.',
            ]);
        }
    }

    private function normalizeSku(?string $sku): ?string
    {
        $sku = trim((string) $sku);

        return $sku === '' ? null : $sku;
    }

    private function ensureVariationCanBeDeleted(
        ProductVariation $variation
    ): void {
        $hasBranchProducts = $variation->branchProducts()->exists();

        $hasInventoryItems = $variation->inventoryItems()->exists();

        if ($hasBranchProducts || $hasInventoryItems) {
            throw ValidationException::withMessages([
                'variation' => 'This variation cannot be deleted because it is assigned to a branch or has inventory records.',
            ]);
        }
    }
}
