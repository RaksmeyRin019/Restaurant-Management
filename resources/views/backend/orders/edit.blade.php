@extends('layouts.backend.app')

@section('title', 'Edit POS Order')

@section('content')
<div
    x-data="posEditSystem({
        order: @js([
            'id' => $order->id,
            'order_number' => $order->order_number,
            'branch_id' => $order->branch_id,
            'order_type' => $order->order_type,
            'restaurant_table_id' => $order->restaurant_table_id,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'currency' => $order->currency,
            'notes' => $order->notes,
            'service_charge' => (float) $order->service_charge,
            'discount_amount' => max(
                0,
                (float) $order->discount_amount -
                (float) $order->items->sum('discount_amount')
            ),
            'tax_amount' => max(
                0,
                (float) $order->tax_amount -
                (float) $order->items->sum('tax_amount')
            ),
            'items' => $order->items->map(function ($item) {
                return [
                    'product_id' => $item->product_id,
                    'variation_id' => $item->product_variation_id,
                    'name' => $item->product_name,
                    'variation_name' => $item->variation_name,
                    'sku' => $item->product_sku,
                    'unit_price' => (float) $item->unit_price,
                    'quantity' => (float) $item->quantity,
                    'discount_amount' => (float) $item->discount_amount,
                    'tax_amount' => (float) $item->tax_amount,
                    'special_instructions' => $item->special_instructions,
                    'add_ons' => $item->addOns->map(function ($addOn) {
                        return [
                            'id' => $addOn->add_on_id,
                            'name' => $addOn->add_on_name,
                            'price' => (float) $addOn->unit_price,
                            'quantity' => (float) $addOn->quantity,
                        ];
                    })->values(),
                ];
            })->values(),
        ]),
        branches: @js($branches->map(fn ($branch) => [
            'id' => $branch->id,
            'name' => $branch->name,
        ])->values()),
        categories: @js($categories->map(fn ($category) => [
            'id' => $category->id,
            'name' => $category->name,
        ])->values()),
        tables: @js($tables->map(fn ($table) => [
            'id' => $table->id,
            'branch_id' => $table->branch_id,
            'name' => $table->table_number . ' - ' . ($table->name ?? ''),
        ])->values()),
        currency: @js($currency),
        productsUrl: @js(route('admin.orders.products')),
        updateUrl: @js(route('admin.orders.update', $order->id)),
    })"
    x-init="init()"
    class="space-y-6"
>
    @csrf

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Edit POS Order</h1>
            <p class="mt-1 text-sm text-gray-500">
                Order: {{ $order->order_number }}
            </p>
        </div>

        <a
            href="{{ route('admin.orders.show', $order->id) }}"
            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
        >
            Back to Order
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        {{-- Order information and products --}}
        <div class="space-y-6 xl:col-span-2">

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="mb-4 text-lg font-semibold text-gray-800">
                    Order Information
                </h2>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Branch
                        </label>
                        <select
                            x-model="branchId"
                            @change="onBranchChange()"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Select branch</option>
                            <template x-for="branch in branches" :key="branch.id">
                                <option :value="String(branch.id)" x-text="branch.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Order Type
                        </label>
                        <select
                            x-model="orderType"
                            @change="onOrderTypeChange()"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="dine_in">Dine In</option>
                            <option value="takeaway">Takeaway</option>
                        </select>
                    </div>

                    <div x-show="orderType === 'dine_in'" x-cloak>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Restaurant Table
                        </label>
                        <select
                            x-model="tableId"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Select table</option>
                            <template x-for="table in filteredTables" :key="table.id">
                                <option :value="String(table.id)" x-text="table.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Customer Name
                        </label>
                        <input
                            type="text"
                            maxlength="180"
                            x-model="customerName"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Customer name"
                        >
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Customer Phone
                        </label>
                        <input
                            type="text"
                            maxlength="30"
                            x-model="customerPhone"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Customer phone"
                        >
                    </div>
                </div>
            </div>

            {{-- Product browser --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-gray-800">
                        Products
                    </h2>

                    <span
                        x-show="loading"
                        class="text-sm text-gray-500"
                    >
                        Loading products...
                    </span>
                </div>

                <div class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <input
                        type="search"
                        x-model="search"
                        @input.debounce.400ms="loadProducts()"
                        placeholder="Search products..."
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >

                    <select
                        x-model="categoryId"
                        @change="loadProducts()"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">All Categories</option>
                        <template x-for="category in categories" :key="category.id">
                            <option :value="String(category.id)" x-text="category.name"></option>
                        </template>
                    </select>
                </div>

                <div
                    x-show="!loading && products.length === 0"
                    class="rounded-lg bg-gray-50 p-8 text-center text-sm text-gray-500"
                >
                    No products found for this branch.
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <template x-for="product in products" :key="product.branch_product_id">
                        <button
                            type="button"
                            @click="openProduct(product)"
                            class="rounded-xl border border-gray-200 p-4 text-left transition hover:border-indigo-400 hover:bg-indigo-50"
                        >
                            <div class="font-semibold text-gray-800" x-text="product.name"></div>

                            <div
                                x-show="product.variation_name"
                                class="mt-1 text-xs text-gray-500"
                                x-text="product.variation_name"
                            ></div>

                            <div class="mt-2 text-sm font-semibold text-indigo-600">
                                <span x-text="formatMoney(product.selling_price)"></span>
                            </div>

                            <div class="mt-1 text-xs text-gray-400" x-text="product.sku"></div>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Cart --}}
        <div class="xl:col-span-1">
            <div class="sticky top-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

                <h2 class="mb-4 text-lg font-semibold text-gray-800">
                    Order Cart
                </h2>

                <div class="mb-4 max-h-[420px] space-y-4 overflow-y-auto">
                    <template x-for="(item, index) in cart" :key="item.key">
                        <div class="border-b border-gray-100 pb-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-medium text-gray-800" x-text="item.name"></div>
                                    <div
                                        x-show="item.variation_name"
                                        class="text-xs text-gray-500"
                                        x-text="item.variation_name"
                                    ></div>
                                    <div class="mt-1 text-xs text-gray-500">
                                        <span x-text="formatMoney(item.unit_price)"></span>
                                        each
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="removeItem(index)"
                                    class="text-sm text-red-500 hover:text-red-700"
                                >
                                    Remove
                                </button>
                            </div>

                            <div class="mt-3 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="changeQuantity(index, -1)"
                                        class="rounded border px-2 py-1"
                                    >−</button>

                                    <span class="min-w-6 text-center" x-text="item.quantity"></span>

                                    <button
                                        type="button"
                                        @click="changeQuantity(index, 1)"
                                        class="rounded border px-2 py-1"
                                    >+</button>
                                </div>

                                <div class="text-sm font-semibold text-gray-800"
                                     x-text="formatMoney(itemTotal(item))"></div>
                            </div>

                            <template x-if="item.add_ons.length">
                                <div class="mt-2 space-y-1">
                                    <template x-for="addon in item.add_ons" :key="addon.id">
                                        <div class="flex justify-between text-xs text-gray-500">
                                            <span x-text="addon.name + ' × ' + addon.quantity"></span>
                                            <span x-text="formatMoney(addon.price * addon.quantity * item.quantity)"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div
                        x-show="cart.length === 0"
                        class="py-8 text-center text-sm text-gray-400"
                    >
                        Your cart is empty.
                    </div>
                </div>

                <div class="space-y-3 border-t border-gray-200 pt-4">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Subtotal</span>
                        <span x-text="formatMoney(subtotal)"></span>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm text-gray-600">
                            Order Discount
                        </label>
                        <input
                            type="number"
                            min="0"
                            step="0.0001"
                            x-model.number="discountAmount"
                            class="w-full rounded-lg border-gray-300 text-sm"
                        >
                    </div>

                    <div>
                        <label class="mb-1 block text-sm text-gray-600">
                            Order Tax
                        </label>
                        <input
                            type="number"
                            min="0"
                            step="0.0001"
                            x-model.number="taxAmount"
                            class="w-full rounded-lg border-gray-300 text-sm"
                        >
                    </div>

                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Service Charge</span>
                        <span x-text="formatMoney(serviceCharge)"></span>
                    </div>

                    <div class="flex justify-between border-t border-gray-200 pt-3 text-lg font-bold">
                        <span>Grand Total</span>
                        <span class="text-indigo-600" x-text="formatMoney(grandTotal)"></span>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        Order Notes
                    </label>
                    <textarea
                        x-model="notes"
                        rows="3"
                        maxlength="5000"
                        class="w-full rounded-lg border-gray-300 text-sm"
                        placeholder="Additional notes..."
                    ></textarea>
                </div>

                <button
                    type="button"
                    @click="updateOrder()"
                    :disabled="submitting || cart.length === 0"
                    class="mt-5 w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span x-show="!submitting">Update Order Draft</span>
                    <span x-show="submitting">Updating...</span>
                </button>

                <p class="mt-2 text-center text-xs text-gray-500">
                    Saving changes will keep this order as a draft.
                </p>
            </div>
        </div>
    </div>

    {{-- Add-on modal --}}
    <div
        x-show="showAddOnModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @click.self="showAddOnModal = false"
    >
        <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800">
                    Select Add-ons
                </h3>

                <button
                    type="button"
                    @click="showAddOnModal = false"
                    class="text-gray-500 hover:text-gray-800"
                >✕</button>
            </div>

            <template x-if="selectedProduct">
                <div>
                    <p class="mb-4 text-sm text-gray-600" x-text="selectedProduct.name"></p>

                    <div class="space-y-3">
                        <template
                            x-for="addon in (selectedProduct.add_ons || [])"
                            :key="addon.id"
                        >
                            <label class="flex items-center justify-between rounded-lg border p-3">
                                <div>
                                    <div class="font-medium text-gray-800" x-text="addon.name"></div>
                                    <div class="text-xs text-gray-500">
                                        <span x-text="formatMoney(addon.price)"></span>
                                        <span x-show="addon.is_required" class="ml-1 text-red-500">
                                            Required
                                        </span>
                                    </div>
                                </div>

                                <input
                                    type="checkbox"
                                    :checked="isAddonSelected(addon.id)"
                                    @change="toggleAddOn(addon)"
                                    class="rounded border-gray-300 text-indigo-600"
                                >
                            </label>
                        </template>
                    </div>

                    <div class="mt-5 flex justify-end gap-2">
                        <button
                            type="button"
                            @click="showAddOnModal = false"
                            class="rounded-lg border px-4 py-2 text-sm"
                        >
                            Cancel
                        </button>

                        <button
                            type="button"
                            @click="addToCart()"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white"
                        >
                            Add to Cart
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('posEditSystem', (config) => ({
        order: config.order,
        branches: config.branches,
        categories: config.categories,
        tables: config.tables,
        currency: config.order.currency || config.currency,
        productsUrl: config.productsUrl,
        updateUrl: config.updateUrl,

        branchId: String(config.order.branch_id),
        orderType: config.order.order_type,
        tableId: config.order.restaurant_table_id
            ? String(config.order.restaurant_table_id)
            : '',

        customerName: config.order.customer_name || '',
        customerPhone: config.order.customer_phone || '',
        notes: config.order.notes || '',

        discountAmount: Number(config.order.discount_amount || 0),
        taxAmount: Number(config.order.tax_amount || 0),
        serviceCharge: Number(config.order.service_charge || 0),

        categoryId: '',
        search: '',
        products: [],
        loading: false,
        submitting: false,

        cart: config.order.items.map((item, index) => ({
            key: `${item.product_id}-${item.variation_id || 0}-${index}`,
            product_id: item.product_id,
            product_variation_id: item.variation_id,
            name: item.name,
            variation_name: item.variation_name,
            sku: item.sku,
            unit_price: Number(item.unit_price),
            quantity: Number(item.quantity),
            discount_amount: Number(item.discount_amount || 0),
            tax_amount: Number(item.tax_amount || 0),
            special_instructions: item.special_instructions || '',
            add_ons: item.add_ons.map(addon => ({
                id: addon.id,
                name: addon.name,
                price: Number(addon.price),
                quantity: Number(addon.quantity || 1),
            })),
        })),

        selectedProduct: null,
        selectedAddOns: [],
        showAddOnModal: false,

        get filteredTables() {
            return this.tables.filter(
                table => String(table.branch_id) === String(this.branchId)
            );
        },

        get subtotal() {
            return this.cart.reduce((total, item) => {
                return total + this.itemTotal(item);
            }, 0);
        },

        get grandTotal() {
            return Math.max(
                0,
                this.subtotal -
                Number(this.discountAmount || 0) +
                Number(this.taxAmount || 0) +
                Number(this.serviceCharge || 0)
            );
        },

        init() {
            this.loadProducts();
        },

        async onBranchChange() {
            this.tableId = '';
            this.cart = [];
            await this.loadProducts();
        },

        onOrderTypeChange() {
            if (this.orderType === 'takeaway') {
                this.tableId = '';
            }
        },

        async loadProducts() {
            if (!this.branchId) {
                this.products = [];
                return;
            }

            this.loading = true;

            try {
                const url = new URL(this.productsUrl, window.location.origin);

                url.searchParams.set('branch_id', this.branchId);

                if (this.categoryId) {
                    url.searchParams.set('category_id', this.categoryId);
                }

                if (this.search) {
                    url.searchParams.set('search', this.search);
                }

                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error('Unable to load products.');
                }

                const result = await response.json();
                this.products = result.products || [];
            } catch (error) {
                alert(error.message || 'Unable to load products.');
            } finally {
                this.loading = false;
            }
        },

        openProduct(product) {
            this.selectedProduct = product;
            this.selectedAddOns = [];
            this.showAddOnModal = true;
        },

        isAddonSelected(addonId) {
            return this.selectedAddOns.some(
                addon => Number(addon.id) === Number(addonId)
            );
        },

        toggleAddOn(addon) {
            if (this.isAddonSelected(addon.id)) {
                this.selectedAddOns = this.selectedAddOns.filter(
                    item => Number(item.id) !== Number(addon.id)
                );
                return;
            }

            this.selectedAddOns.push({
                id: addon.id,
                name: addon.name,
                price: Number(addon.price),
                quantity: 1,
            });
        },

        addToCart() {
            if (!this.selectedProduct) {
                return;
            }

            const missingRequired = (
                this.selectedProduct.add_ons || []
            ).some(addon => {
                return addon.is_required &&
                    !this.isAddonSelected(addon.id);
            });

            if (missingRequired) {
                alert('Please select all required add-ons.');
                return;
            }

            const product = this.selectedProduct;

            const existing = this.cart.find(item => {
                return Number(item.product_id) === Number(product.product_id) &&
                    Number(item.product_variation_id || 0) ===
                    Number(product.variation_id || 0) &&
                    JSON.stringify(item.add_ons.map(a => a.id).sort()) ===
                    JSON.stringify(this.selectedAddOns.map(a => a.id).sort());
            });

            if (existing) {
                existing.quantity += 1;
            } else {
                this.cart.push({
                    key: `${product.branch_product_id}-${Date.now()}`,
                    product_id: product.product_id,
                    product_variation_id: product.variation_id || null,
                    name: product.name,
                    variation_name: product.variation_name || null,
                    sku: product.sku || null,
                    unit_price: Number(product.selling_price),
                    quantity: 1,
                    discount_amount: 0,
                    tax_amount: 0,
                    special_instructions: '',
                    add_ons: this.selectedAddOns.map(addon => ({ ...addon })),
                });
            }

            this.showAddOnModal = false;
            this.selectedProduct = null;
            this.selectedAddOns = [];
        },

        itemTotal(item) {
            const addOnTotal = item.add_ons.reduce((total, addon) => {
                return total + Number(addon.price) *
                    Number(addon.quantity || 1);
            }, 0);

            return (
                (Number(item.unit_price) + addOnTotal) *
                Number(item.quantity)
            );
        },

        changeQuantity(index, amount) {
            const item = this.cart[index];

            item.quantity = Math.max(
                1,
                Number(item.quantity) + amount
            );
        },

        removeItem(index) {
            this.cart.splice(index, 1);
        },

        formatMoney(value) {
            return `${Number(value || 0).toFixed(2)} ${this.currency}`;
        },

        async updateOrder() {
            if (!this.branchId) {
                alert('Please select a branch.');
                return;
            }

            if (this.orderType === 'dine_in' && !this.tableId) {
                alert('Please select a restaurant table.');
                return;
            }

            if (this.cart.length === 0) {
                alert('Please add at least one product.');
                return;
            }

            if (
                Number(this.discountAmount) < 0 ||
                Number(this.taxAmount) < 0 ||
                !Number.isFinite(Number(this.discountAmount)) ||
                !Number.isFinite(Number(this.taxAmount))
            ) {
                alert('Please enter valid discount and tax amounts.');
                return;
            }

            if (Number(this.discountAmount) > this.subtotal) {
                alert('Discount cannot exceed the subtotal.');
                return;
            }

            this.submitting = true;

            try {
                const response = await fetch(this.updateUrl, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]'
                        )?.getAttribute('content') || '',
                    },
                    body: JSON.stringify({
                        branch_id: Number(this.branchId),
                        order_type: this.orderType,
                        restaurant_table_id: this.orderType === 'dine_in'
                            ? Number(this.tableId)
                            : null,
                        customer_name: this.customerName || null,
                        customer_phone: this.customerPhone || null,
                        currency: this.currency,
                        notes: this.notes || null,
                        discount_amount: Number(this.discountAmount),
                        tax_amount: Number(this.taxAmount),
                        action: 'draft',
                        items: this.cart.map(item => ({
                            product_id: Number(item.product_id),
                            variation_id: item.product_variation_id
                                ? Number(item.product_variation_id)
                                : null,
                            quantity: Number(item.quantity),
                            discount_amount: Number(item.discount_amount || 0),
                            tax_amount: Number(item.tax_amount || 0),
                            special_instructions: item.special_instructions || null,
                            add_ons: item.add_ons.map(addon => ({
                                add_on_id: Number(addon.id),
                                quantity: Number(addon.quantity || 1),
                            })),
                        })),
                    }),
                });

                const result = await response.json();

                if (!response.ok) {
                    const errors = result.errors
                        ? Object.values(result.errors).flat().join('\n')
                        : result.message || 'Unable to update order.';

                    throw new Error(errors);
                }

                window.location.href = result.redirect ||
                    `/admin/orders/${this.order.id}`;
            } catch (error) {
                alert(error.message || 'Unable to update order.');
            } finally {
                this.submitting = false;
            }
        },
    }));
});
</script>
@endsection
