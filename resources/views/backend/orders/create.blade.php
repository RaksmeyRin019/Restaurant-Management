@extends('layouts.backend.app')

@section('title', 'Point of Sale')

@section('content')
<div
    x-data="posSystem({
        branches: @js($branches->map(fn($branch) => [
            'id' => $branch->id,
            'name' => $branch->name,
        ])->values()),

        categories: @js($categories->map(fn($category) => [
            'id' => $category->id,
            'name' => $category->name,
        ])->values()),

        tables: @js($tables->map(fn($table) => [
            'id' => $table->id,
            'branch_id' => $table->branch_id,
            'table_number' => $table->table_number,
            'name' => $table->name,
        ])->values()),

        warehouses: @js($warehouses->map(fn($warehouse) => [
            'id' => $warehouse->id,
            'branch_id' => $warehouse->branch_id,
            'name' => $warehouse->name,
        ])->values()),

        currency: @js($currency),
        productsUrl: @js(route('admin.orders.products')),
        storeUrl: @js(route('admin.orders.store')),
    })"
    class="space-y-6"
>
    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Point of Sale
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Create a new restaurant order.
            </p>
        </div>

        <a href="{{ route('admin.orders.index') }}"
           class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
            Back to Orders
        </a>
    </div>

    <form @submit.prevent="submitOrder()">
        @csrf

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

            {{-- LEFT: PRODUCTS --}}
            <div class="space-y-5 xl:col-span-2">

                {{-- Order Configuration --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-4 font-semibold text-slate-800">
                        Order Information
                    </h2>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Branch *
                            </label>

                            <select
                                x-model="branchId"
                                @change="onBranchChange()"
                                required
                                class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="">Select branch</option>
                                <template x-for="branch in branches" :key="branch.id">
                                    <option :value="branch.id" x-text="branch.name"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Order Type *
                            </label>

                            <select
                                x-model="orderType"
                                @change="onOrderTypeChange()"
                                class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"
                            >
                                <option value="dine_in">Dine In</option>
                                <option value="takeaway">Takeaway</option>
                            </select>
                        </div>

                        <div x-show="orderType === 'dine_in'" x-cloak>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Restaurant Table *
                            </label>

                            <select
                                x-model="tableId"
                                :required="orderType === 'dine_in'"
                                class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"
                            >
                                <option value="">Select table</option>
                                <template x-for="table in filteredTables" :key="table.id">
                                    <option :value="table.id"
                                            x-text="table.name || table.table_number">
                                    </option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Inventory Warehouse *
                            </label>

                            <select
                                x-model="warehouseId"
                                required
                                class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"
                            >
                                <option value="">Select warehouse</option>
                                <template x-for="warehouse in filteredWarehouses" :key="warehouse.id">
                                    <option :value="warehouse.id" x-text="warehouse.name"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Customer Name
                            </label>
                            <input
                                type="text"
                                x-model="customerName"
                                maxlength="255"
                                placeholder="Customer name"
                                class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"
                            >
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-medium text-slate-700">
                                Customer Phone
                            </label>
                            <input
                                type="text"
                                x-model="customerPhone"
                                maxlength="30"
                                placeholder="Customer phone"
                                class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"
                            >
                        </div>
                    </div>
                </div>

                {{-- Product Browser --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <h2 class="font-semibold text-slate-800">
                            Products
                        </h2>

                        <input
                            type="search"
                            x-model="search"
                            @input.debounce.400ms="loadProducts()"
                            placeholder="Search products..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm sm:w-64"
                        >
                    </div>

                    {{-- Categories --}}
                    <div class="mb-5 flex flex-wrap gap-2">
                        <button
                            type="button"
                            @click="categoryId = ''; loadProducts()"
                            :class="categoryId === ''
                                ? 'bg-emerald-600 text-white'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="rounded-full px-4 py-2 text-xs font-semibold"
                        >
                            All Products
                        </button>

                        <template x-for="category in categories" :key="category.id">
                            <button
                                type="button"
                                @click="categoryId = String(category.id); loadProducts()"
                                :class="categoryId === String(category.id)
                                    ? 'bg-emerald-600 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                class="rounded-full px-4 py-2 text-xs font-semibold"
                                x-text="category.name"
                            ></button>
                        </template>
                    </div>

                    {{-- Loading --}}
                    <div x-show="loading" class="py-10 text-center text-sm text-slate-500">
                        Loading products...
                    </div>

                    {{-- Product Cards --}}
                    <div x-show="!loading" class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">

                        <template x-for="product in products" :key="product.branch_product_id">
                            <button
                                type="button"
                                @click="openProduct(product)"
                                class="overflow-hidden rounded-2xl border border-slate-200 text-left transition hover:border-emerald-500 hover:shadow-md"
                            >
                                <div class="flex h-28 items-center justify-center bg-slate-100">
                                    <template x-if="product.image">
                                        <img
                                            :src="'/storage/' + product.image"
                                            :alt="product.name"
                                            class="h-full w-full object-cover"
                                        >
                                    </template>

                                    <template x-if="!product.image">
                                        <span class="text-3xl">🍽️</span>
                                    </template>
                                </div>

                                <div class="p-3">
                                    <p class="truncate text-sm font-semibold text-slate-800"
                                       x-text="product.name"></p>

                                    <p x-show="product.variation_name"
                                       class="mt-1 text-xs text-slate-500"
                                       x-text="product.variation_name"></p>

                                    <p class="mt-2 font-bold text-emerald-600"
                                       x-text="formatMoney(product.selling_price)"></p>
                                </div>
                            </button>
                        </template>

                    </div>

                    <div
                        x-show="!loading && branchId && products.length === 0"
                        class="py-12 text-center text-sm text-slate-500"
                    >
                        No products available for this branch.
                    </div>

                    <div
                        x-show="!branchId"
                        class="py-12 text-center text-sm text-slate-500"
                    >
                        Please select a branch to view products.
                    </div>
                </div>
            </div>

            {{-- RIGHT: CART --}}
            <div class="xl:col-span-1">
                <div class="sticky top-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <div class="mb-5 flex items-center justify-between">
                        <h2 class="font-semibold text-slate-800">
                            Shopping Cart
                        </h2>

                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700"
                              x-text="cart.length + ' items'"></span>
                    </div>

                    {{-- Cart Items --}}
                    <div class="max-h-[400px] space-y-4 overflow-y-auto">

                        <template x-for="(item, index) in cart" :key="item.key">
                            <div class="border-b border-slate-100 pb-4">

                                <div class="flex justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800"
                                           x-text="item.name"></p>

                                        <p class="mt-1 text-xs text-slate-500"
                                           x-text="formatMoney(item.unit_price) + ' / unit'"></p>

                                        <template x-for="addon in item.add_ons" :key="addon.id">
                                            <p class="mt-1 text-xs text-slate-500"
                                               x-text="'+ ' + addon.name"></p>
                                        </template>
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
                                    <div class="flex items-center gap-3">
                                        <button type="button"
                                                @click="changeQuantity(index, -1)"
                                                class="h-8 w-8 rounded-lg bg-slate-100 font-bold">
                                            -
                                        </button>

                                        <span class="text-sm font-semibold"
                                              x-text="item.quantity"></span>

                                        <button type="button"
                                                @click="changeQuantity(index, 1)"
                                                class="h-8 w-8 rounded-lg bg-slate-100 font-bold">
                                            +
                                        </button>
                                    </div>

                                    <span class="text-sm font-bold text-slate-800"
                                          x-text="formatMoney(itemTotal(item))"></span>
                                </div>
                            </div>
                        </template>

                        <div x-show="cart.length === 0"
                             class="py-12 text-center text-sm text-slate-400">
                            Your cart is empty.
                        </div>
                    </div>

                    {{-- Discount and Tax --}}
                    <div class="mt-5 space-y-3 border-t border-slate-200 pt-5">

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">
                                Discount Amount
                            </label>

                            <input
                                type="number"
                                min="0"
                                step="0.0001"
                                x-model.number="discountAmount"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">
                                Tax Amount
                            </label>

                            <input
                                type="number"
                                min="0"
                                step="0.0001"
                                x-model.number="taxAmount"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                            >
                        </div>

                        <div class="flex justify-between text-sm text-slate-500">
                            <span>Subtotal</span>
                            <span x-text="formatMoney(subtotal)"></span>
                        </div>

                        <div class="flex justify-between text-sm text-slate-500">
                            <span>Discount</span>
                            <span x-text="'-' + formatMoney(discountAmount)"></span>
                        </div>

                        <div class="flex justify-between text-sm text-slate-500">
                            <span>Tax</span>
                            <span x-text="formatMoney(taxAmount)"></span>
                        </div>

                        <div class="flex justify-between border-t border-slate-200 pt-4">
                            <span class="font-bold text-slate-800">Grand Total</span>
                            <span class="text-xl font-bold text-emerald-600"
                                  x-text="formatMoney(grandTotal)"></span>
                        </div>
                    </div>

                    {{-- Order Notes --}}
                    <div class="mt-5">
                        <label class="mb-2 block text-xs font-medium text-slate-600">
                            Order Notes
                        </label>

                        <textarea
                            x-model="notes"
                            rows="2"
                            maxlength="2000"
                            placeholder="Additional notes..."
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        ></textarea>
                    </div>

                    {{-- Actions --}}
                    <div class="mt-5 space-y-3">
                        <button
                            type="button"
                            @click="submitOrder('draft')"
                            :disabled="submitting || cart.length === 0"
                            class="w-full rounded-xl border border-slate-300 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                        >
                            Save Draft
                        </button>

                        <button
                            type="button"
                            @click="submitOrder('submit')"
                            :disabled="submitting || cart.length === 0"
                            class="w-full rounded-xl bg-emerald-600 py-3 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                        >
                            <span x-text="submitting ? 'Processing...' : 'Submit Order'"></span>
                        </button>
                    </div>

                </div>
            </div>
        </div>
    </form>

    {{-- Product Add-on Modal --}}
    <div
        x-show="selectedProduct !== null"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
        @keydown.escape.window="selectedProduct = null"
    >
        <div
            @click.outside="selectedProduct = null"
            class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"
        >
            <template x-if="selectedProduct">
                <div>
                    <h3 class="text-lg font-bold text-slate-800"
                        x-text="selectedProduct.name"></h3>

                    <p class="mt-1 text-sm text-slate-500"
                       x-text="formatMoney(selectedProduct.selling_price)"></p>

                    <div class="mt-5 space-y-3">
                        <h4 class="text-sm font-semibold text-slate-700">
                            Add-ons
                        </h4>

                        <template x-for="addon in selectedProduct.add_ons" :key="addon.id">
                            <label class="flex items-center justify-between rounded-xl border border-slate-200 p-3">
                                <div class="flex items-center gap-2">
                                    <input
                                        type="checkbox"
                                        :value="addon.id"
                                        :checked="selectedAddOns.includes(addon.id)"
                                        @change="toggleAddOn(addon.id, $event.target.checked)"
                                    >

                                    <span class="text-sm text-slate-700"
                                          x-text="addon.name"></span>

                                    <span x-show="addon.is_required"
                                          class="text-xs text-red-500">
                                        Required
                                    </span>
                                </div>

                                <span class="text-sm font-semibold"
                                      x-text="formatMoney(addon.price)"></span>
                            </label>
                        </template>

                        <p x-show="selectedProduct.add_ons.length === 0"
                           class="text-sm text-slate-500">
                            No add-ons available.
                        </p>
                    </div>

                    <div class="mt-6 flex gap-3">
                        <button
                            type="button"
                            @click="selectedProduct = null"
                            class="flex-1 rounded-xl border border-slate-300 py-3 text-sm font-semibold"
                        >
                            Cancel
                        </button>

                        <button
                            type="button"
                            @click="addToCart()"
                            class="flex-1 rounded-xl bg-emerald-600 py-3 text-sm font-semibold text-white"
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
    Alpine.data('posSystem', (config) => ({
        branches: config.branches,
        categories: config.categories,
        tables: config.tables,
        warehouses: config.warehouses,
        currency: config.currency,
        productsUrl: config.productsUrl,
        storeUrl: config.storeUrl,

        branchId: '',
        orderType: 'dine_in',
        tableId: '',
        warehouseId: '',

        customerName: '',
        customerPhone: '',
        notes: '',

        categoryId: '',
        search: '',
        products: [],
        loading: false,

        cart: [],
        selectedProduct: null,
        selectedAddOns: [],

        discountAmount: 0,
        taxAmount: 0,

        submitting: false,

        get filteredTables() {
            return this.tables.filter(table =>
                String(table.branch_id) === String(this.branchId)
            );
        },

        get filteredWarehouses() {
            return this.warehouses.filter(warehouse =>
                String(warehouse.branch_id) === String(this.branchId)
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
                Number(this.taxAmount || 0)
            );
        },

        onBranchChange() {
            this.tableId = '';
            this.warehouseId = '';
            this.cart = [];
            this.loadProducts();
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
                const params = new URLSearchParams({
                    branch_id: this.branchId,
                    category_id: this.categoryId,
                    search: this.search,
                });

                const response = await fetch(
                    `${this.productsUrl}?${params.toString()}`,
                    {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    }
                );

                if (!response.ok) {
                    throw new Error('Unable to load products.');
                }

                const data = await response.json();
                this.products = data.products || [];

            } catch (error) {
                alert(error.message);
                this.products = [];
            } finally {
                this.loading = false;
            }
        },

        openProduct(product) {
            this.selectedProduct = product;
            this.selectedAddOns = [];
        },

        toggleAddOn(id, checked) {
            if (checked && !this.selectedAddOns.includes(id)) {
                this.selectedAddOns.push(id);
            } else {
                this.selectedAddOns = this.selectedAddOns.filter(
                    addonId => addonId !== id
                );
            }
        },

        addToCart() {
            const product = this.selectedProduct;

            if (!product) return;

            const missingRequired = product.add_ons.some(addon =>
                addon.is_required &&
                !this.selectedAddOns.includes(addon.id)
            );

            if (missingRequired) {
                alert('Please select all required add-ons.');
                return;
            }

            const selectedAddOns = product.add_ons
                .filter(addon => this.selectedAddOns.includes(addon.id))
                .map(addon => ({
                    id: addon.id,
                    name: addon.name,
                    price: Number(addon.price),
                }));

            const key = [
                product.branch_product_id,
                ...selectedAddOns.map(addon => addon.id).sort((a, b) => a - b)
            ].join('-');

            const existing = this.cart.find(item => item.key === key);

            if (existing) {
                existing.quantity++;
            } else {
                this.cart.push({
                    key,
                    product_id: product.product_id,
                    product_variation_id: product.variation_id,
                    name: product.name,
                    variation_name: product.variation_name,
                    unit_price: Number(product.selling_price),
                    quantity: 1,
                    add_ons: selectedAddOns,
                });
            }

            this.selectedProduct = null;
            this.selectedAddOns = [];
        },

        itemTotal(item) {
            const addonTotal = item.add_ons.reduce(
                (total, addon) => total + addon.price,
                0
            );

            return (item.unit_price + addonTotal) * item.quantity;
        },

        changeQuantity(index, amount) {
            this.cart[index].quantity += amount;

            if (this.cart[index].quantity <= 0) {
                this.removeItem(index);
            }
        },

        removeItem(index) {
            this.cart.splice(index, 1);
        },

        formatMoney(value) {
            return new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(Number(value || 0)) + ' ' + this.currency;
        },

        async submitOrder(action) {
            if (this.submitting) return;

            if (!this.branchId || !this.warehouseId) {
                alert('Please select a branch and warehouse.');
                return;
            }

            if (this.orderType === 'dine_in' && !this.tableId) {
                alert('Please select a restaurant table.');
                return;
            }

            if (this.cart.length === 0) {
                alert('Please add products to your cart.');
                return;
            }

            if (
                Number(this.discountAmount) < 0 ||
                Number(this.taxAmount) < 0 ||
                Number(this.discountAmount) > this.subtotal
            ) {
                alert('Please check discount and tax amounts.');
                return;
            }

            this.submitting = true;

            try {
                const payload = {
                    branch_id: Number(this.branchId),
                    order_type: this.orderType,
                    restaurant_table_id: this.orderType === 'dine_in'
                        ? Number(this.tableId)
                        : null,

                    warehouse_id: Number(this.warehouseId),

                    customer_name: this.customerName || null,
                    customer_phone: this.customerPhone || null,
                    notes: this.notes || null,

                    currency: this.currency,

                    discount_amount: Number(this.discountAmount || 0),
                    tax_amount: Number(this.taxAmount || 0),

                    action,

                    items: this.cart.map(item => ({
                        product_id: item.product_id,
                        variation_id: item.product_variation_id,
                        quantity: item.quantity,
                        special_instructions: null,

                        add_ons: item.add_ons.map(addon => ({
                            add_on_id: addon.id,
                            quantity: 1,
                        })),
                    })),
                };

                const response = await fetch(this.storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]'
                        )?.content || '',
                    },
                    body: JSON.stringify(payload),
                });

                const data = await response.json();

                if (!response.ok) {
                    const message = data.message ||
                        Object.values(data.errors || {}).flat().join('\n') ||
                        'Unable to create order.';

                    throw new Error(message);
                }

                window.location.href = data.redirect ||
                    `/admin/orders/${data.order_id}`;

            } catch (error) {
                alert(error.message);
            } finally {
                this.submitting = false;
            }
        },
    }));
});
</script>
@endsection
