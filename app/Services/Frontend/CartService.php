<?php

namespace App\Services\Frontend;

use App\Models\AddOn;
use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Repositories\Contracts\Frontend\CartRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService implements \App\Services\Contracts\Frontend\CartServiceInterface
{
    public function __construct(
        protected CartRepositoryInterface $cartRepository
    ) {}

    public function getOrCreateCart(): Cart
    {
        [$restaurant, $branch] = $this->getCurrentContext();

        $sessionId = request()->session()->getId();
        $customerId = auth()->id();

        $cart = $this->cartRepository->findActiveCart(
            $restaurant->id,
            $branch->id,
            $sessionId,
            $customerId
        );

        if ($cart) {
            return $cart;
        }

        return $this->cartRepository->create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customerId,
            'session_id' => $sessionId,
            'currency' => $restaurant->default_currency ?? 'USD',
            'status' => 'active',
        ]);
    }

    public function getCart(): ?Cart
    {
        [$restaurant, $branch] = $this->getCurrentContext();

        return $this->cartRepository->findActiveCart(
            $restaurant->id,
            $branch->id,
            request()->session()->getId(),
            auth()->id()
        );
    }

    public function addItem(array $data): Cart
    {
        return DB::transaction(function () use ($data) {
            [$restaurant, $branch] = $this->getCurrentContext();

            $cart = $this->getOrCreateCart();

            if (
                (int) $cart->restaurant_id !== (int) $restaurant->id ||
                (int) $cart->branch_id !== (int) $branch->id
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart does not match the selected branch.',
                ]);
            }

            $cart = $this->cartRepository->findActiveCartForUpdate(
                $cart->id,
                $cart->restaurant_id,
                $cart->branch_id
            );

            if (!$cart) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is no longer available.',
                ]);
            }

            $productId = (int) ($data['product_id'] ?? 0);

            $variationId = isset($data['variation_id'])
                ? (int) $data['variation_id']
                : null;

            $quantity = (float) ($data['quantity'] ?? 1);

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Quantity must be greater than zero.',
                ]);
            }

            $product = Product::query()
                ->where('id', $productId)
                ->where('restaurant_id', $cart->restaurant_id)
                ->where('status', 'active')
                ->first();

            if (!$product) {
                throw ValidationException::withMessages([
                    'product_id' => 'This product is unavailable.',
                ]);
            }

            if ($variationId !== null) {
                $variation = ProductVariation::query()
                    ->where('id', $variationId)
                    ->where('product_id', $product->id)
                    ->where('status', 'active')
                    ->first();

                if (!$variation) {
                    throw ValidationException::withMessages([
                        'variation_id' => 'The selected variation is unavailable.',
                    ]);
                }
            } else {
                $variation = null;
            }

            $branchProduct = BranchProduct::query()
                ->where('branch_id', $cart->branch_id)
                ->where('product_id', $product->id)
                ->where('variation_id', $variationId)
                ->where('is_available', true)
                ->where('is_visible', true)
                ->first();

            if (!$branchProduct) {
                throw ValidationException::withMessages([
                    'product_id' => 'This product is not available at the selected branch.',
                ]);
            }

            $requestedAddOns = $data['add_ons'] ?? [];

            if (!is_array($requestedAddOns)) {
                throw ValidationException::withMessages([
                    'add_ons' => 'Invalid add-on selection.',
                ]);
            }

            $addOnQuantities = [];

            foreach ($requestedAddOns as $addOnData) {
                $addOnId = (int) ($addOnData['add_on_id'] ?? 0);
                $addOnQuantity = (float) ($addOnData['quantity'] ?? 1);

                if ($addOnId <= 0 || $addOnQuantity <= 0) {
                    throw ValidationException::withMessages([
                        'add_ons' => 'Invalid add-on quantity or selection.',
                    ]);
                }

                if (isset($addOnQuantities[$addOnId])) {
                    throw ValidationException::withMessages([
                        'add_ons' => 'Duplicate add-ons are not allowed.',
                    ]);
                }

                $addOnQuantities[$addOnId] = $addOnQuantity;
            }

            $addOns = $product->addOns()
                ->whereIn('add_ons.id', array_keys($addOnQuantities))
                ->where('add_ons.status', 'active')
                ->get();

            if ($addOns->count() !== count($addOnQuantities)) {
                throw ValidationException::withMessages([
                    'add_ons' => 'One or more selected add-ons are invalid.',
                ]);
            }

            $requiredAddOns = $product->addOns()
                ->wherePivot('is_required', true)
                ->where('add_ons.status', 'active')
                ->get();

            foreach ($requiredAddOns as $requiredAddOn) {
                if (!isset($addOnQuantities[$requiredAddOn->id])) {
                    throw ValidationException::withMessages([
                        'add_ons' => "Please select the required add-on: {$requiredAddOn->name}.",
                    ]);
                }
            }

            $cart->load('items.addOns');

            $existingItem = $cart->items->first(function ($item) use (
                $productId,
                $variationId,
                $addOnQuantities
            ) {
                if (
                    (int) $item->product_id !== $productId ||
                    (int) $item->product_variation_id !== (int) $variationId
                ) {
                    return false;
                }

                $existingAddOnQuantities = [];

                foreach ($item->addOns as $existingAddOn) {
                    $existingAddOnQuantities[(int) $existingAddOn->add_on_id] =
                        (float) $existingAddOn->quantity;
                }

                $newAddOnQuantities = [];

                foreach ($addOnQuantities as $addOnId => $addOnQuantity) {
                    $newAddOnQuantities[(int) $addOnId] =
                        (float) $addOnQuantity;
                }

                ksort($existingAddOnQuantities);
                ksort($newAddOnQuantities);

                return $existingAddOnQuantities === $newAddOnQuantities;
            });

            if ($existingItem) {
                $existingItem->quantity =
                    (float) $existingItem->quantity + $quantity;

                $existingItem->save();

                $this->recalculateItem($existingItem);
            } else {
                $item = $cart->items()->create([
                    'product_id' => $product->id,
                    'product_variation_id' => $variation?->id,
                    'product_name' => $product->name,
                    'variation_name' => $variation?->name,
                    'product_sku' => $variation?->sku ?? $product->sku,
                    'quantity' => $quantity,
                    'unit_price' => $branchProduct->selling_price,
                    'subtotal' => 0,
                ]);

                foreach ($addOns as $addOn) {
                    $addOnQuantity = $addOnQuantities[$addOn->id];
                    $unitPrice = (float) $addOn->price;

                    $item->addOns()->create([
                        'add_on_id' => $addOn->id,
                        'add_on_name' => $addOn->name,
                        'quantity' => $addOnQuantity,
                        'unit_price' => $unitPrice,
                        'total_price' => round(
                            $addOnQuantity * $unitPrice,
                            4
                        ),
                    ]);
                }

                $this->recalculateItem($item);
            }

            return $this->cartRepository->findByIdWithItems(
                $cart->id,
                $cart->restaurant_id,
                $cart->branch_id
            );
        });
    }

    public function updateItem(int $itemId, array $data): Cart
    {
        return DB::transaction(function () use ($itemId, $data) {
            [$restaurant, $branch] = $this->getCurrentContext();

            $cart = $this->getCart();

            if (!$cart) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is no longer available.',
                ]);
            }

            if (
                (int) $cart->restaurant_id !== (int) $restaurant->id ||
                (int) $cart->branch_id !== (int) $branch->id
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart does not match the selected branch.',
                ]);
            }

            $lockedCart = $this->cartRepository->findActiveCartForUpdate(
                $cart->id,
                $cart->restaurant_id,
                $cart->branch_id
            );

            if (!$lockedCart) {
                abort(404);
            }

            $item = $lockedCart->items()
                ->where('id', $itemId)
                ->firstOrFail();

            $quantity = (float) ($data['quantity'] ?? 0);

            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Quantity must be greater than zero.',
                ]);
            }

            $item->update([
                'quantity' => $quantity,
            ]);

            $this->recalculateItem($item);

            return $this->cartRepository->findByIdWithItems(
                $lockedCart->id,
                $lockedCart->restaurant_id,
                $lockedCart->branch_id
            );
        });
    }

    public function removeItem(int $itemId): Cart
    {
        return DB::transaction(function () use ($itemId) {
            [$restaurant, $branch] = $this->getCurrentContext();

            $cart = $this->getCart();

            if (!$cart) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is no longer available.',
                ]);
            }

            if (
                (int) $cart->restaurant_id !== (int) $restaurant->id ||
                (int) $cart->branch_id !== (int) $branch->id
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart does not match the selected branch.',
                ]);
            }

            $lockedCart = $this->cartRepository->findActiveCartForUpdate(
                $cart->id,
                $cart->restaurant_id,
                $cart->branch_id
            );

            if (!$lockedCart) {
                abort(404);
            }

            $item = $lockedCart->items()
                ->where('id', $itemId)
                ->firstOrFail();

            $item->addOns()->delete();
            $item->delete();

            return $this->cartRepository->findByIdWithItems(
                $lockedCart->id,
                $lockedCart->restaurant_id,
                $lockedCart->branch_id
            );
        });
    }

    public function clearCart(): void
    {
        DB::transaction(function () {
            $cart = $this->getCart();

            if (!$cart) {
                return;
            }

            $lockedCart = $this->cartRepository->findActiveCartForUpdate(
                $cart->id,
                $cart->restaurant_id,
                $cart->branch_id
            );

            if ($lockedCart) {
                $items = $lockedCart->items()
                    ->with('addOns')
                    ->get();

                foreach ($items as $item) {
                    $item->addOns()->delete();
                    $item->delete();
                }
            }
        });
    }

    public function getCartSummary(): array
    {
        $cart = $this->getCart();

        if (!$cart) {
            return [
                'subtotal' => 0,
                'item_count' => 0,
                'items' => [],
            ];
        }

        $cart->load('items.addOns');

        return [
            'subtotal' => round(
                $cart->items->sum('subtotal'),
                4
            ),
            'item_count' => $cart->items->sum('quantity'),
            'items' => $cart->items,
        ];
    }

    private function recalculateItem(CartItem $item): void
    {
        $item->load('addOns');

        $addOnTotal = $item->addOns->sum('total_price');

        $unitTotal = (float) $item->unit_price + $addOnTotal;

        $item->subtotal = round(
            $unitTotal * (float) $item->quantity,
            4
        );

        $item->save();
    }

    private function getCurrentContext(): array
    {
        $restaurant = request()->attributes->get('currentRestaurant');

        if (!$restaurant) {
            abort(404, 'Restaurant not found.');
        }

        $session = request()->session();

        $qrTableId = $session->get('public_table_id');
        $qrSessionId = $session->get('public_table_session_id');

        // Normal website ordering.
        if (!$qrTableId && !$qrSessionId) {
            $branch = $this->resolveWebsiteBranch(
                $restaurant,
                $session
            );

            return [$restaurant, $branch];
        }

        // QR context must contain both IDs.
        if (!$qrTableId || !$qrSessionId) {
            $this->clearQrContext($session);

            abort(403, 'Your table session is invalid. Please scan the QR code again.');
        }

        $table = RestaurantTable::query()
            ->where('id', $qrTableId)
            ->where('is_active', true)
            ->whereHas('branch', function ($query) use ($restaurant) {
                $query->where('restaurant_id', $restaurant->id)
                    ->where('status', 'active');
            })
            ->with('branch')
            ->first();

        if (!$table) {
            $this->clearQrContext($session);

            abort(403, 'This table is no longer available. Please scan the QR code again.');
        }

        $tableSession = TableSession::query()
            ->where('id', $qrSessionId)
            ->where('restaurant_table_id', $table->id)
            ->where('status', 'active')
            ->first();

        if (!$tableSession) {
            $this->clearQrContext($session);

            abort(403, 'Your table session has ended. Please scan the QR code again.');
        }

        $branch = $table->branch;

        if (
            !$branch ||
            (int) $branch->restaurant_id !== (int) $restaurant->id ||
            $branch->status !== 'active'
        ) {
            $this->clearQrContext($session);

            abort(403, 'The table branch is no longer available.');
        }

        $session->put('public_branch_id', $branch->id);

        return [$restaurant, $branch];
    }

    private function resolveWebsiteBranch($restaurant, $session): Branch
    {
        $branchId = $session->get('public_branch_id');

        $branch = null;

        if ($branchId) {
            $branch = Branch::query()
                ->where('id', $branchId)
                ->where('restaurant_id', $restaurant->id)
                ->where('status', 'active')
                ->first();
        }

        if (!$branch) {
            $branch = Branch::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->first();

            if ($branch) {
                $session->put('public_branch_id', $branch->id);
            } else {
                $session->forget('public_branch_id');
            }
        }

        if (!$branch) {
            abort(404, 'No active branch is available.');
        }

        return $branch;
    }

    private function clearQrContext($session): void
    {
        $session->forget([
            'public_table_id',
            'public_table_session_id',
            'public_branch_id',
        ]);
    }

}
