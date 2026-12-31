<?php

namespace App\Services;

use App\Models\AddOn;
use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemAddOn;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\Warehouse;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Services\Contracts\InventoryTransactionServiceInterface;
use App\Services\Contracts\RecipeIngredientServiceInterface;
use App\Services\Contracts\RecipeServiceInterface;
use App\Services\Contracts\UnitConversionServiceInterface;
use App\Services\Interfaces\BranchTaxRateServiceInterface;
use App\Services\Interfaces\OrderServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class OrderService implements OrderServiceInterface
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected InventoryTransactionServiceInterface $inventoryTransactionService,
        protected RecipeServiceInterface $recipeService,
        protected RecipeIngredientServiceInterface $recipeIngredientService,
        protected UnitConversionServiceInterface $unitConversionService,
        protected BranchTaxRateServiceInterface $branchTaxRateService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Order Retrieval
    |--------------------------------------------------------------------------
    */

    public function getOrders(
        int $restaurantId,
        array $filters = [],
        ?array $branchIds = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->orderRepository->paginate(
            $restaurantId,
            $filters,
            $branchIds,
            $perPage
        );
    }

    public function getOrder(
        int $restaurantId,
        int $orderId
    ): Order {
        $order = $this->orderRepository->findById(
            $restaurantId,
            $orderId
        );

        if (!$order) {
            throw (new ModelNotFoundException())
                ->setModel(Order::class, [$orderId]);
        }

        return $order;
    }

    /*
    |--------------------------------------------------------------------------
    | Create Order Draft
    |--------------------------------------------------------------------------
    */
    public function createDraft(
        int $restaurantId,
        array $data,
        array $items
    ): Order {
        return DB::transaction(function () use (
            $restaurantId,
            $data,
            $items
        ) {
            if (empty($items)) {
                throw ValidationException::withMessages([
                    'items' => 'An order must contain at least one product.',
                ]);
            }

            $branch = $this->validateBranch(
                $restaurantId,
                (int) ($data['branch_id'] ?? 0)
            );

            $restaurant = Restaurant::query()
                ->whereKey($restaurantId)
                ->firstOrFail();

            $orderType = $data['order_type'] ?? 'dine_in';

            if (!in_array($orderType, ['dine_in', 'takeaway'], true)) {
                throw ValidationException::withMessages([
                    'order_type' => 'Invalid order type.',
                ]);
            }

            $table = $this->validateTable(
                $branch,
                $data['restaurant_table_id'] ?? null,
                $orderType
            );

            $tableSession = $this->validateTableSession(
                $table,
                $data['table_session_id'] ?? null
            );

            $order = $this->orderRepository->create([
                'restaurant_id' => $restaurantId,
                'branch_id' => $branch->id,
                'restaurant_table_id' => $table?->id,
                'table_session_id' => $tableSession?->id,
                'order_number' => $this->generateOrderNumber($restaurantId),
                'order_source' => $data['order_source'] ?? 'pos',
                'order_type' => $orderType,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'currency' => $restaurant->default_currency ?? 'USD',
                'subtotal' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'service_charge' => 0,
                'grand_total' => 0,
                'status' => 'draft',
                'created_by' => Auth::id(),
                'notes' => $data['notes'] ?? null,
            ]);

            $subtotal = 0;

            foreach ($items as $index => $itemData) {
                $subtotal += $this->createOrderItem(
                    $restaurantId,
                    $branch,
                    $order,
                    $itemData,
                    $index
                );
            }

            $subtotal = $this->money($subtotal);

            $itemDiscountTotal = $this->money(
                (float) $order->items()->sum('discount_amount')
            );

            $orderDiscount = $this->validateMoneyAmount(
                $data['discount_amount'] ?? 0,
                'discount_amount'
            );

            $totalDiscount = $this->money(
                $itemDiscountTotal + $orderDiscount
            );

            if ($totalDiscount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' =>
                        'Total discount cannot exceed the order subtotal.',
                ]);
            }

            $taxableAmount = $this->money(
                $subtotal - $totalDiscount
            );

            $taxCalculation = $this->calculateBranchTax(
                $branch->id,
                $taxableAmount
            );

            $totalTax = $taxCalculation['tax_amount'];
            $isInclusiveTax = $taxCalculation['is_inclusive'];

            $orderItems = $order->items()->get();

            $taxableItems = $orderItems->map(function ($orderItem) use (
                $orderDiscount,
                $subtotal,
                $itemDiscountTotal
            ) {
                $itemBase = max(
                    0,
                    (float) $orderItem->subtotal
                    - (float) $orderItem->discount_amount
                );

                $remainingBeforeOrderDiscount = max(
                    0,
                    $subtotal - $itemDiscountTotal
                );

                $allocatedOrderDiscount = $remainingBeforeOrderDiscount > 0
                    ? $orderDiscount * (
                        $itemBase / $remainingBeforeOrderDiscount
                    )
                    : 0;

                return [
                    'item' => $orderItem,
                    'order_discount' => $allocatedOrderDiscount,
                    'taxable' => max(0, $itemBase - $allocatedOrderDiscount),
                ];
            });

            $totalItemTaxable = $this->money(
                (float) $taxableItems->sum('taxable')
            );

            $remainingTax = $totalTax;

            foreach ($taxableItems as $index => $entry) {
                $isLast = $index === $taxableItems->count() - 1;

                $itemTax = 0;

                if ($totalItemTaxable > 0) {
                    $itemTax = $isLast
                        ? $remainingTax
                        : $this->money(
                            $totalTax * (
                                $entry['taxable'] / $totalItemTaxable
                            )
                        );
                }

                $remainingTax = $this->money(
                    $remainingTax - $itemTax
                );

                $itemLineTotal = $this->money(
                    (float) $entry['item']->subtotal
                    - (float) $entry['item']->discount_amount
                    - (float) $entry['order_discount']
                    + ($isInclusiveTax ? 0 : $itemTax)
                );

                $entry['item']->update([
                    'tax_amount' => $itemTax,
                    'line_total' => $itemLineTotal,
                ]);
            }

            $serviceCharge = 0;

            $grandTotal = $this->money(
                $subtotal
                - $totalDiscount
                + ($isInclusiveTax ? 0 : $totalTax)
                + $serviceCharge
            );

            $this->orderRepository->update($order, [
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $totalTax,
                'service_charge' => $serviceCharge,
                'grand_total' => $grandTotal,
            ]);

            return $this->getOrder(
                $restaurantId,
                $order->id
            );
        });
    }


    /*
    |--------------------------------------------------------------------------
    | Create Order Item
    |--------------------------------------------------------------------------
    */

    protected function createOrderItem(
        int $restaurantId,
        Branch $branch,
        Order $order,
        array $itemData,
        int $index
    ): float {
        $field = "items.{$index}";

        $productId = (int) ($itemData['product_id'] ?? 0);

        if ($productId <= 0) {
            throw ValidationException::withMessages([
                "{$field}.product_id" => 'A valid product is required.',
            ]);
        }

        $product = Product::query()
            ->where('restaurant_id', $restaurantId)
            ->whereKey($productId)
            ->where('status', 'active')
            ->first();

        if (!$product) {
            throw ValidationException::withMessages([
                "{$field}.product_id" => 'Product not found or inactive.',
            ]);
        }

        $quantity = $this->validateQuantity(
            $itemData['quantity'] ?? null,
            "{$field}.quantity"
        );

        $variation = $this->validateVariation(
            $product,
            $itemData['variation_id'] ?? null,
            $field
        );

        $branchProduct = $this->findBranchProduct(
            $branch,
            $product,
            $variation,
            $field
        );

        $unitPrice = (float) $branchProduct->selling_price;

        $selectedAddOns = $this->validateAddOns(
            $product,
            $itemData['add_ons'] ?? [],
            $field
        );

        $productSubtotal = $this->money(
            $quantity * $unitPrice
        );

        $addOnsTotal = 0;

        foreach ($selectedAddOns as $addOnData) {
            $addOnTotal = $this->money(
                $quantity
                * $addOnData['quantity']
                * $addOnData['unit_price']
            );

            $addOnsTotal += $addOnTotal;
        }

        $itemSubtotal = $this->money(
            $productSubtotal + $addOnsTotal
        );

        $itemDiscount = $this->validateMoneyAmount(
            $itemData['discount_amount'] ?? 0,
            "{$field}.discount_amount"
        );

        $itemTax = 0;

        if ($itemDiscount > $itemSubtotal) {
            throw ValidationException::withMessages([
                "{$field}.discount_amount" =>
                    'Item discount cannot exceed its subtotal.',
            ]);
        }

        $itemLineTotal = $this->money(
            $itemSubtotal - $itemDiscount + $itemTax
        );

        $orderItem = $order->items()->create([
            'product_id' => $product->id,
            'product_variation_id' => $variation?->id,
            'product_name' => $product->name,
            'variation_name' => $variation?->name,
            'product_sku' => $variation?->sku ?? $product->sku,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => $itemDiscount,
            'tax_amount' => $itemTax,
            'subtotal' => $itemSubtotal,
            'line_total' => $itemLineTotal,
            'status' => 'pending',
            'special_instructions' =>
                $itemData['special_instructions'] ?? null,
        ]);

        foreach ($selectedAddOns as $addOnData) {
            $orderItem->addOns()->create([
                'add_on_id' => $addOnData['add_on']->id,
                'add_on_name' => $addOnData['add_on']->name,
                'quantity' => $addOnData['quantity'],
                'unit_price' => $addOnData['unit_price'],
                'total_price' => $this->money(
                    $quantity
                    * $addOnData['quantity']
                    * $addOnData['unit_price']
                ),
            ]);
        }

        return $itemSubtotal;
    }

    /*
    |--------------------------------------------------------------------------
    | Calculate Branch Tax
    |--------------------------------------------------------------------------
    */

    protected function calculateBranchTax(
        int $branchId,
        float $taxableAmount
    ): array {
        $assignment = $this->branchTaxRateService
            ->getActiveDefaultForBranch($branchId);

        if (!$assignment || !$assignment->taxRate) {
            return [
                'tax_amount' => 0,
                'is_inclusive' => false,
            ];
        }

        $taxRate = $assignment->taxRate;

        if (!$taxRate->is_active || !$assignment->is_active) {
            return [
                'tax_amount' => 0,
                'is_inclusive' => false,
            ];
        }

        $rate = (float) $taxRate->tax_rate;

        if (
            !is_finite($rate)
            || $rate < 0
            || ($taxRate->tax_type === 'percentage' && $rate > 100)
        ) {
            throw new InvalidArgumentException(
                'The configured branch tax rate is invalid.'
            );
        }

        $isInclusive = $taxRate->tax_calculation === 'inclusive';

        if ($taxableAmount <= 0 || $rate <= 0) {
            return [
                'tax_amount' => 0,
                'is_inclusive' => $isInclusive,
            ];
        }

        if ($taxRate->tax_type === 'percentage') {
            $tax = $isInclusive
                ? $taxableAmount * ($rate / (100 + $rate))
                : $taxableAmount * ($rate / 100);
        } elseif ($taxRate->tax_type === 'fixed') {
            $tax = $rate;
        } else {
            throw new InvalidArgumentException(
                'Unsupported tax type.'
            );
        }

        $tax = $this->money($tax);

        if ($isInclusive && $tax > $taxableAmount) {
            throw ValidationException::withMessages([
                'tax_amount' => 'Inclusive tax cannot exceed the taxable amount.',
            ]);
        }

        return [
            'tax_amount' => $tax,
            'is_inclusive' => $isInclusive,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Product Variation
    |--------------------------------------------------------------------------
    */

    protected function validateVariation(
        Product $product,
        mixed $variationId,
        string $field
    ): ?ProductVariation {
        $activeVariations = $product->variations()
            ->where('status', 'active');

        if ($variationId === null || $variationId === '') {
            if ($activeVariations->exists()) {
                throw ValidationException::withMessages([
                    "{$field}.variation_id" =>
                        'Please select a product variation.',
                ]);
            }

            return null;
        }

        $variation = $product->variations()
            ->whereKey($variationId)
            ->where('status', 'active')
            ->first();

        if (!$variation) {
            throw ValidationException::withMessages([
                "{$field}.variation_id" =>
                    'The selected variation is invalid.',
            ]);
        }

        return $variation;
    }

    /*
    |--------------------------------------------------------------------------
    | Find Branch-Specific Product Price
    |--------------------------------------------------------------------------
    */

    protected function findBranchProduct(
        Branch $branch,
        Product $product,
        ?ProductVariation $variation,
        string $field
    ): BranchProduct {
        $query = BranchProduct::query()
            ->where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->where('is_available', true)
            ->where('is_visible', true);

        if ($variation) {
            $query->where('variation_id', $variation->id);
        } else {
            $query->whereNull('variation_id');
        }

        $records = $query->limit(2)->get();

        if ($records->isEmpty()) {
            throw ValidationException::withMessages([
                "{$field}.product_id" =>
                    'This product is unavailable at the selected branch.',
            ]);
        }

        if ($records->count() > 1) {
            throw new InvalidArgumentException(
                "Duplicate branch product pricing records found for product {$product->id}."
            );
        }

        return $records->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Product Add-ons
    |--------------------------------------------------------------------------
    */

    protected function validateAddOns(
        Product $product,
        mixed $addOns,
        string $field
    ): array {
        if (!is_array($addOns)) {
            throw ValidationException::withMessages([
                "{$field}.add_ons" => 'Invalid add-on selection.',
            ]);
        }

        $availableAddOns = $product->addOns()
            ->where('add_ons.status', 'active')
            ->get()
            ->keyBy('id');

        $selected = [];
        $selectedIds = [];

        foreach ($addOns as $index => $addOnData) {
            $addOnId = (int) ($addOnData['add_on_id'] ?? 0);

            if ($addOnId <= 0 || isset($selectedIds[$addOnId])) {
                throw ValidationException::withMessages([
                    "{$field}.add_ons.{$index}.add_on_id" =>
                        'Invalid or duplicate add-on.',
                ]);
            }

            $addOn = $availableAddOns->get($addOnId);

            if (!$addOn) {
                throw ValidationException::withMessages([
                    "{$field}.add_ons.{$index}.add_on_id" =>
                        'This add-on is not available for the selected product.',
                ]);
            }

            $addOnQuantity = $this->validateQuantity(
                $addOnData['quantity'] ?? 1,
                "{$field}.add_ons.{$index}.quantity"
            );

            $selected[] = [
                'add_on' => $addOn,
                'quantity' => $addOnQuantity,
                'unit_price' => (float) $addOn->price,
            ];

            $selectedIds[$addOnId] = true;
        }

        foreach ($availableAddOns as $addOn) {
            if (
                $addOn->pivot->is_required
                && !isset($selectedIds[$addOn->id])
            ) {
                throw ValidationException::withMessages([
                    "{$field}.add_ons" =>
                        "The add-on {$addOn->name} is required.",
                ]);
            }
        }

        return $selected;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Branch
    |--------------------------------------------------------------------------
    */

    protected function validateBranch(
        int $restaurantId,
        int $branchId
    ): Branch {
        if ($branchId <= 0) {
            throw ValidationException::withMessages([
                'branch_id' => 'A valid branch is required.',
            ]);
        }

        $branch = Branch::query()
            ->where('restaurant_id', $restaurantId)
            ->whereKey($branchId)
            ->where('status', 'active')
            ->first();

        if (!$branch) {
            throw ValidationException::withMessages([
                'branch_id' => 'Branch not found or inactive.',
            ]);
        }

        return $branch;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Restaurant Table
    |--------------------------------------------------------------------------
    */

    protected function validateTable(
        Branch $branch,
        mixed $tableId,
        string $orderType
    ): ?RestaurantTable {
        if (!$tableId) {
            if ($orderType === 'dine_in') {
                throw ValidationException::withMessages([
                    'restaurant_table_id' =>
                        'A table is required for dine-in orders.',
                ]);
            }

            return null;
        }

        $table = RestaurantTable::query()
            ->where('branch_id', $branch->id)
            ->whereKey($tableId)
            ->where('is_active', true)
            ->first();

        if (!$table) {
            throw ValidationException::withMessages([
                'restaurant_table_id' =>
                    'The selected table is unavailable.',
            ]);
        }

        return $table;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Table Session
    |--------------------------------------------------------------------------
    */

    
    protected function validateTableSession(
        ?RestaurantTable $table,
        mixed $sessionId
    ): ?TableSession {
        if (!$table) {
            if ($sessionId) {
                throw ValidationException::withMessages([
                    'table_session_id' =>
                        'A table session requires a selected table.',
                ]);
            }

            return null;
        }

        if (!$sessionId) {
            throw ValidationException::withMessages([
                'table_session_id' =>
                    'An active table session is required for dine-in orders.',
            ]);
        }

        $session = TableSession::query()
            ->where('restaurant_table_id', $table->id)
            ->whereKey($sessionId)
            ->where('status', 'active')
            ->first();

        if (!$session) {
            throw ValidationException::withMessages([
                'table_session_id' =>
                    'The selected table session is invalid or inactive.',
            ]);
        }

        return $session;
    }


    /*
    |--------------------------------------------------------------------------
    | Generate Order Number
    |--------------------------------------------------------------------------
    */

    protected function generateOrderNumber(
        int $restaurantId
    ): string {
        do {
            $orderNumber = 'ORD-'
                . now()->format('YmdHis')
                . '-'
                . Str::upper(Str::random(6));

            $exists = Order::withTrashed()
                ->where('restaurant_id', $restaurantId)
                ->where('order_number', $orderNumber)
                ->exists();

        } while ($exists);

        return $orderNumber;
    }

    /*
    |--------------------------------------------------------------------------
    | Quantity and Money Validation
    |--------------------------------------------------------------------------
    */

    protected function validateQuantity(
        mixed $quantity,
        string $field
    ): float {
        if (
            !is_numeric($quantity)
            || !is_finite((float) $quantity)
        ) {
            throw ValidationException::withMessages([
                $field => 'Quantity must be a valid number.',
            ]);
        }

        $quantity = round((float) $quantity, 4);

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                $field => 'Quantity must be greater than zero.',
            ]);
        }

        return $quantity;
    }

    protected function validateMoneyAmount(
        mixed $amount,
        string $field
    ): float {
        if (
            !is_numeric($amount)
            || !is_finite((float) $amount)
        ) {
            throw ValidationException::withMessages([
                $field => 'Amount must be a valid number.',
            ]);
        }

        $amount = round((float) $amount, 4);

        if ($amount < 0 || $amount > 999999999999.9999) {
            throw ValidationException::withMessages([
                $field => 'Amount is outside the allowed range.',
            ]);
        }

        return $amount;
    }

    protected function money(float $amount): float
    {
        if (!is_finite($amount)) {
            throw new InvalidArgumentException(
                'Invalid monetary calculation.'
            );
        }

        return round($amount, 4);
    }

    
    public function updateDraft(
        int $restaurantId,
        int $orderId,
        array $data,
        array $items
    ): Order {
        return DB::transaction(function () use (
            $restaurantId,
            $orderId,
            $data,
            $items
        ) {
            if (empty($items)) {
                throw ValidationException::withMessages([
                    'items' => 'An order must contain at least one product.',
                ]);
            }

            $order = $this->orderRepository->findByIdForUpdate(
                $restaurantId,
                $orderId
            );

            if (!$order) {
                throw (new ModelNotFoundException())
                    ->setModel(Order::class, [$orderId]);
            }

            if ($order->status !== 'draft') {
                throw ValidationException::withMessages([
                    'order' => 'Only draft orders can be updated.',
                ]);
            }

            $oldItemDiscount = $this->money(
                (float) $order->items()->sum('discount_amount')
            );

            $previousOrderDiscount = $this->money(
                max(0, (float) $order->discount_amount - $oldItemDiscount)
            );

            $branch = $this->validateBranch(
                $restaurantId,
                (int) ($data['branch_id'] ?? $order->branch_id)
            );

            $restaurant = Restaurant::query()
                ->whereKey($restaurantId)
                ->firstOrFail();

            $orderType = $data['order_type'] ?? $order->order_type;

            if (!in_array($orderType, ['dine_in', 'takeaway'], true)) {
                throw ValidationException::withMessages([
                    'order_type' => 'Invalid order type.',
                ]);
            }

            $table = $this->validateTable(
                $branch,
                $data['restaurant_table_id'] ?? null,
                $orderType
            );

            $tableSession = $this->validateTableSession(
                $table,
                $data['table_session_id'] ?? null
            );

            foreach ($order->items()->get() as $oldItem) {
                $oldItem->addOns()->delete();
                $oldItem->delete();
            }

            $subtotal = 0;

            foreach ($items as $index => $itemData) {
                $subtotal += $this->createOrderItem(
                    $restaurantId,
                    $branch,
                    $order,
                    $itemData,
                    $index
                );
            }

            $subtotal = $this->money($subtotal);

            $itemDiscountTotal = $this->money(
                (float) $order->items()->sum('discount_amount')
            );

            $orderDiscount = array_key_exists('discount_amount', $data)
                ? $this->validateMoneyAmount(
                    $data['discount_amount'] ?? 0,
                    'discount_amount'
                )
                : $previousOrderDiscount;

            $totalDiscount = $this->money(
                $itemDiscountTotal + $orderDiscount
            );

            if ($totalDiscount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' =>
                        'Total discount cannot exceed the order subtotal.',
                ]);
            }

            // Recalculate tax using the selected branch's active default tax.
            $taxableAmount = $this->money(
                $subtotal - $totalDiscount
            );

            $taxCalculation = $this->calculateBranchTax(
                $branch->id,
                $taxableAmount
            );

            $totalTax = $taxCalculation['tax_amount'];
            $isInclusiveTax = $taxCalculation['is_inclusive'];

            $orderItems = $order->items()->get();

            $taxableItems = $orderItems->map(function ($orderItem) use (
                $orderDiscount,
                $subtotal,
                $itemDiscountTotal
            ) {
                $itemBase = max(
                    0,
                    (float) $orderItem->subtotal
                    - (float) $orderItem->discount_amount
                );

                $remainingBeforeOrderDiscount = max(
                    0,
                    $subtotal - $itemDiscountTotal
                );

                $allocatedOrderDiscount = $remainingBeforeOrderDiscount > 0
                    ? $orderDiscount * (
                        $itemBase / $remainingBeforeOrderDiscount
                    )
                    : 0;

                return [
                    'item' => $orderItem,
                    'order_discount' => $allocatedOrderDiscount,
                    'taxable' => max(0, $itemBase - $allocatedOrderDiscount),
                ];
            });

            $totalItemTaxable = $this->money(
                (float) $taxableItems->sum('taxable')
            );

            $remainingTax = $totalTax;

            foreach ($taxableItems as $index => $entry) {
                $isLast = $index === $taxableItems->count() - 1;

                $itemTax = 0;

                if ($totalItemTaxable > 0) {
                    $itemTax = $isLast
                        ? $remainingTax
                        : $this->money(
                            $totalTax * (
                                $entry['taxable'] / $totalItemTaxable
                            )
                        );
                }

                $remainingTax = $this->money(
                    $remainingTax - $itemTax
                );

                $itemLineTotal = $this->money(
                    (float) $entry['item']->subtotal
                    - (float) $entry['item']->discount_amount
                    - (float) $entry['order_discount']
                    + ($isInclusiveTax ? 0 : $itemTax)
                );

                $entry['item']->update([
                    'tax_amount' => $itemTax,
                    'line_total' => $itemLineTotal,
                ]);
            }

            $serviceCharge = $this->money(
                (float) $order->service_charge
            );

            $grandTotal = $this->money(
                $subtotal
                - $totalDiscount
                + ($isInclusiveTax ? 0 : $totalTax)
                + $serviceCharge
            );

            $this->orderRepository->update($order, [
                'branch_id' => $branch->id,
                'restaurant_table_id' => $table?->id,
                'table_session_id' => $tableSession?->id,
                'order_type' => $orderType,
                'customer_name' => $data['customer_name']
                    ?? $order->customer_name,
                'customer_phone' => $data['customer_phone']
                    ?? $order->customer_phone,
                'currency' => $data['currency']
                    ?? $order->currency
                    ?? $restaurant->default_currency,
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $totalTax,
                'service_charge' => $serviceCharge,
                'grand_total' => $grandTotal,
                'notes' => $data['notes'] ?? $order->notes,
            ]);

            return $this->getOrder(
                $restaurantId,
                $order->id
            );
        });
    }
        
    public function deleteDraft(
        int $restaurantId,
        int $orderId
    ): bool {
        return DB::transaction(function () use (
            $restaurantId,
            $orderId
        ) {
            $order = $this->orderRepository->findByIdForUpdate(
                $restaurantId,
                $orderId
            );

            if (!$order) {
                throw (new ModelNotFoundException())
                    ->setModel(Order::class, [$orderId]);
            }

            if ($order->status !== 'draft') {
                throw ValidationException::withMessages([
                    'order' => 'Only draft orders can be deleted.',
                ]);
            }

            // Remove child records first because foreign keys use RESTRICT.
            foreach ($order->items()->get() as $item) {
                $item->addOns()->delete();
                $item->delete();
            }

            // Soft-delete the order while retaining its order number
            // and historical record.
            return (bool) $order->delete();
        });
    }

    public function submitToKitchen(
        int $restaurantId,
        int $orderId,
        int $warehouseId
    ): Order {
        return DB::transaction(function () use (
            $restaurantId,
            $orderId,
            $warehouseId
        ) {
            // 1. Lock the order.
            $order = $this->orderRepository->findByIdForUpdate(
                $restaurantId,
                $orderId
            );

            if (!$order) {
                throw (new ModelNotFoundException())
                    ->setModel(Order::class, [$orderId]);
            }

            if ($order->status !== 'draft') {
                throw ValidationException::withMessages([
                    'order' => 'Only draft orders can be submitted to the kitchen.',
                ]);
            }

            // 2. Validate the selected warehouse.
            $warehouse = Warehouse::query()
                ->whereKey($warehouseId)
                ->where('branch_id', $order->branch_id)
                ->where('status', 'active')
                ->first();

            if (!$warehouse) {
                throw ValidationException::withMessages([
                    'warehouse_id' =>
                        'The selected warehouse is invalid or inactive for this branch.',
                ]);
            }

            // 3. Lock and retrieve order items.
            $items = $order->items()
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Cannot submit an empty order.',
                ]);
            }

            foreach ($items as $orderItem) {
                if ($orderItem->kitchenItems()->exists()) {
                    throw ValidationException::withMessages([
                        'order' =>
                            'Kitchen items already exist for this order.',
                    ]);
                }

                // 4. Deduct recipe ingredients when an active recipe exists.
                $this->deductRecipeIngredients(
                    $restaurantId,
                    $order,
                    $orderItem,
                    $warehouseId
                );

                // 5. Create kitchen item.
                $orderItem->kitchenItems()->create([
                    'status' => 'pending',
                    'quantity' => $orderItem->quantity,
                    'priority' => 0,
                ]);

                $orderItem->update([
                    'status' => 'pending',
                ]);
            }

            // 6. Mark order as submitted.
            $this->orderRepository->update($order, [
                'status' => 'pending',
            ]);

            return $this->getOrder(
                $restaurantId,
                $order->id
            );
        });
    }

    
    public function cancelOrder(
        int $restaurantId,
        int $orderId,
        ?string $reason = null
    ): Order {
        return DB::transaction(function () use (
            $restaurantId,
            $orderId,
            $reason
        ) {
            $order = $this->orderRepository->findByIdForUpdate(
                $restaurantId,
                $orderId
            );

            if (!$order) {
                throw (new ModelNotFoundException())
                    ->setModel(Order::class, [$orderId]);
            }

            if ($order->status !== 'pending') {
                throw ValidationException::withMessages([
                    'order' => 'Only pending orders can be cancelled.',
                ]);
            }

            $items = $order->items()
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'order' => 'The order has no items to cancel.',
                ]);
            }

            foreach ($items as $orderItem) {
                $kitchenItems = $orderItem->kitchenItems()
                    ->lockForUpdate()
                    ->get();

                if ($kitchenItems->isEmpty()) {
                    throw ValidationException::withMessages([
                        'order' =>
                            'Kitchen records are missing. Cancellation requires manual review.',
                    ]);
                }

                foreach ($kitchenItems as $kitchenItem) {
                    if ($kitchenItem->status !== 'pending') {
                        throw ValidationException::withMessages([
                            'order' =>
                                'This order cannot be cancelled automatically because kitchen preparation has started. Manual review is required.',
                        ]);
                    }
                }
            }

            $itemIds = $items->pluck('id')->all();

            $deductions = \App\Models\InventoryTransaction::query()
                ->where('reference_type', 'pos_order_item')
                ->whereIn('reference_id', $itemIds)
                ->where('transaction_type', 'stock_out')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($deductions as $deduction) {
                $quantity = abs((float) $deduction->quantity);

                if (!is_finite($quantity) || $quantity <= 0) {
                    throw ValidationException::withMessages([
                        'inventory' =>
                            'An original inventory deduction has an invalid quantity.',
                    ]);
                }

                $this->inventoryTransactionService->recordStockIn(
                    $restaurantId,
                    (int) $deduction->warehouse_id,
                    (int) $deduction->inventory_item_id,
                    $quantity,
                    (float) $deduction->unit_cost,
                    'pos_order_cancellation',
                    $order->id,
                    "Inventory restored for cancelled order {$order->order_number}"
                );
            }

            foreach ($items as $orderItem) {
                $orderItem->kitchenItems()->update([
                    'status' => 'cancelled',
                ]);

                $orderItem->update([
                    'status' => 'cancelled',
                ]);
            }

            $cancellationNote = 'Order cancelled';

            if ($reason !== null && trim($reason) !== '') {
                $cancellationNote .= ': ' . trim($reason);
            }

            $existingNotes = trim((string) $order->notes);

            $updatedNotes = $existingNotes !== ''
                ? $existingNotes . "\n" . $cancellationNote
                : $cancellationNote;
            $this->orderRepository->update($order, [
                'status' => 'cancelled',
                'notes' => $updatedNotes,
            ]);

            return $this->getOrder(
                $restaurantId,
                $order->id
            );
        });
    }

    protected function deductRecipeIngredients(
        int $restaurantId,
        Order $order,
        OrderItem $orderItem,
        int $warehouseId
    ): void {
        // Find branch-specific recipe first, then central fallback.
        $recipe = $this->recipeService->getActiveRecipe(
            $restaurantId,
            $orderItem->product_id,
            $order->branch_id
        );

        // Option B: products without recipes are allowed.
        if (!$recipe) {
            return;
        }

        if ((float) $recipe->yield_quantity <= 0) {
            throw ValidationException::withMessages([
                'recipe' => 'Recipe yield quantity must be greater than zero.',
            ]);
        }

        $recipeIngredients = $this->recipeIngredientService
            ->getIngredients($restaurantId, $recipe->id);

        if ($recipeIngredients->isEmpty()) {
            throw ValidationException::withMessages([
                'recipe' => 'The active recipe has no ingredients.',
            ]);
        }

        foreach ($recipeIngredients as $recipeIngredient) {
            // Calculate recipe quantity based on ordered product quantity.
            $requiredQuantity = (
                (float) $recipeIngredient->quantity
                / (float) $recipe->yield_quantity
            ) * (float) $orderItem->quantity;

            // Include ingredient wastage.
            $requiredQuantity = $this->recipeIngredientService
                ->calculateIngredientQuantity(
                    $requiredQuantity,
                    (float) $recipeIngredient->wastage_percentage
                );

            // Find the ingredient's inventory item.
            $inventoryItem = InventoryItem::query()
                ->where('restaurant_id', $restaurantId)
                ->where('ingredient_id', $recipeIngredient->ingredient_id)
                ->whereNull('product_variation_id')
                ->where('is_active', true)
                ->first();

            if (!$inventoryItem) {
                throw ValidationException::withMessages([
                    'inventory' =>
                        "No active inventory item exists for ingredient ID {$recipeIngredient->ingredient_id}.",
                ]);
            }

            // Convert recipe unit into inventory item's base unit.
            $fromUnitId = (int) $recipeIngredient->unit_id;
            $toUnitId = (int) $inventoryItem->unit_id;

            if ($fromUnitId !== $toUnitId) {
                if (!$this->unitConversionService->hasConversion(
                    $fromUnitId,
                    $toUnitId
                )) {
                    throw ValidationException::withMessages([
                        'unit_conversion' =>
                            "No direct unit conversion exists for ingredient {$recipeIngredient->ingredient_id}.",
                    ]);
                }

                $requiredQuantity = $this->unitConversionService
                    ->convertQuantity(
                        $requiredQuantity,
                        $fromUnitId,
                        $toUnitId
                    );
            }

            $requiredQuantity = round($requiredQuantity, 4);

            if (
                !is_finite($requiredQuantity)
                || $requiredQuantity <= 0
            ) {
                throw ValidationException::withMessages([
                    'inventory' => 'Invalid ingredient deduction quantity.',
                ]);
            }

            $this->inventoryTransactionService->recordStockOut(
                $restaurantId,
                $warehouseId,
                $inventoryItem->id,
                $requiredQuantity,
                'pos_order_item',
                $orderItem->id,
                "Ingredient deduction for order {$order->order_number}"
            );
        }
    }

}
