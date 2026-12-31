<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\InventoryItem;
use App\Models\ProductVariation;
use App\Models\Unit;
use App\Repositories\Contracts\InventoryItemRepositoryInterface;
use App\Services\Contracts\InventoryItemServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryItemService implements InventoryItemServiceInterface
{
    public function __construct(
        protected InventoryItemRepositoryInterface $inventoryItemRepository
    ) {}

    public function getInventoryItems(
        int $restaurantId,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->inventoryItemRepository->paginate(
            $restaurantId,
            $filters,
            $perPage
        );
    }

    public function getActiveInventoryItems(
        int $restaurantId
    ): Collection {
        return $this->inventoryItemRepository
            ->getActiveByRestaurant($restaurantId);
    }

    public function getInventoryItem(
        int $restaurantId,
        int $inventoryItemId
    ): InventoryItem {
        return $this->inventoryItemRepository->findById(
            $restaurantId,
            $inventoryItemId
        );
    }

    public function createInventoryItem(
        int $restaurantId,
        array $data
    ): InventoryItem {
        $data = $this->prepareAndValidateData(
            $restaurantId,
            $data
        );

        return DB::transaction(function () use ($data) {
            return $this->inventoryItemRepository->create($data);
        });
    }

    
    public function updateInventoryItem(
        int $restaurantId,
        int $inventoryItemId,
        array $data
    ): InventoryItem {
        return DB::transaction(function () use (
            $restaurantId,
            $inventoryItemId,
            $data
        ) {
            $inventoryItem = $this->inventoryItemRepository
                ->findByIdForUpdate(
                    $restaurantId,
                    $inventoryItemId
                );

            $mergedData = array_merge(
                $inventoryItem->only([
                    'ingredient_id',
                    'product_variation_id',
                    'unit_id',
                    'name',
                    'item_type',
                    'is_active',
                ]),
                $data
            );

            $this->ensureSourceCanBeChanged(
                $inventoryItem,
                $mergedData
            );

            $validatedData = $this->prepareAndValidateData(
                $restaurantId,
                $mergedData,
                $inventoryItemId
            );

            return $this->inventoryItemRepository->update(
                $restaurantId,
                $inventoryItemId,
                $validatedData
            );
        });
    }


    
    public function deleteInventoryItem(
        int $restaurantId,
        int $inventoryItemId
    ): bool {
        return DB::transaction(function () use (
            $restaurantId,
            $inventoryItemId
        ) {
            $inventoryItem = $this->inventoryItemRepository
                ->findByIdForUpdate(
                    $restaurantId,
                    $inventoryItemId
                );

            $hasHistory =
                $this->inventoryItemRepository->hasStocks($inventoryItemId)
                || $this->inventoryItemRepository->hasTransactions($inventoryItemId)
                || $this->inventoryItemRepository->hasAdjustmentHistory($inventoryItemId)
                || $this->inventoryItemRepository->hasTransferHistory($inventoryItemId);

            if ($hasHistory) {
                throw ValidationException::withMessages([
                    'inventory_item' => 'This inventory item cannot be deleted because it has stock or inventory history.',
                ]);
            }

            return $this->inventoryItemRepository->delete(
                $restaurantId,
                $inventoryItemId
            );
        });
    }


    private function prepareAndValidateData(
        int $restaurantId,
        array $data,
        ?int $ignoreId = null
    ): array {
        $ingredientId = isset($data['ingredient_id'])
            ? (int) $data['ingredient_id']
            : null;

        $variationId = isset($data['product_variation_id'])
            ? (int) $data['product_variation_id']
            : null;

        // Exactly one source must be selected.
        if (($ingredientId === null) === ($variationId === null)) {
            throw ValidationException::withMessages([
                'ingredient_id' => 'Select either an ingredient or a product variation, but not both.',
            ]);
        }

        if ($ingredientId !== null) {
            $ingredient = Ingredient::query()
                ->where('restaurant_id', $restaurantId)
                ->where('status', 'active')
                ->find($ingredientId);

            if (!$ingredient) {
                throw ValidationException::withMessages([
                    'ingredient_id' => 'The selected ingredient is invalid or inactive.',
                ]);
            }

            $expectedUnitId = (int) $ingredient->unit_id;
            $expectedType = 'ingredient';
        } else {
            $variation = ProductVariation::query()
                ->with('product')
                ->whereHas('product', function ($query) use ($restaurantId) {
                    $query->where('restaurant_id', $restaurantId);
                })
                ->where('status', 'active')
                ->find($variationId);

            if (!$variation) {
                throw ValidationException::withMessages([
                    'product_variation_id' => 'The selected product variation is invalid or inactive.',
                ]);
            }

            $expectedUnitId = null;
            $expectedType = 'product';
        }

        if ($this->inventoryItemRepository->sourceExists(
            $restaurantId,
            $ingredientId,
            $variationId,
            $ignoreId
        )) {
            throw ValidationException::withMessages([
                $ingredientId !== null
                    ? 'ingredient_id'
                    : 'product_variation_id'
                    => 'This source already has an inventory item.',
            ]);
        }

        $unit = Unit::query()
            ->where('is_active', true)
            ->find($data['unit_id'] ?? null);

        if (!$unit) {
            throw ValidationException::withMessages([
                'unit_id' => 'The selected unit is invalid or inactive.',
            ]);
        }

        if ($ingredientId !== null && $unit->id !== $expectedUnitId) {
            throw ValidationException::withMessages([
                'unit_id' => 'Ingredient inventory must use the ingredient base unit.',
            ]);
        }

        if ($variationId !== null) {
            $data['unit_id'] = $unit->id;
        }

        $data['restaurant_id'] = $restaurantId;
        $data['ingredient_id'] = $ingredientId;
        $data['product_variation_id'] = $variationId;
        $data['item_type'] = $expectedType;

        return $data;
    }

    private function ensureSourceCanBeChanged(
        InventoryItem $item,
        array $data
    ): void {
        $sourceChanged =
            (int) ($item->ingredient_id ?? 0)
                !== (int) ($data['ingredient_id'] ?? 0)
            ||
            (int) ($item->product_variation_id ?? 0)
                !== (int) ($data['product_variation_id'] ?? 0);

        if (!$sourceChanged) {
            return;
        }

        $hasHistory =
            $this->inventoryItemRepository->hasStocks($item->id)
            || $this->inventoryItemRepository->hasTransactions($item->id)
            || $this->inventoryItemRepository->hasAdjustmentHistory($item->id)
            || $this->inventoryItemRepository->hasTransferHistory($item->id);

        if ($hasHistory) {
            throw ValidationException::withMessages([
                'inventory_item' => 'The source cannot be changed because this item has stock or inventory history.',
            ]);
        }
    }
}
