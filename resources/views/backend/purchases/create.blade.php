@extends('layouts.backend.app')

@section('title', 'Create Purchase')

@section('content')
<div class="max-w-7xl mx-auto space-y-6"
     x-data="purchaseForm()">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Create Purchase</h1>
            <p class="text-sm text-gray-500 mt-1">
                Create a new supplier purchase order.
            </p>
        </div>

        <a href="{{ route('admin.purchases.index') }}"
           class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
            Back
        </a>
    </div>

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
            <p class="font-semibold mb-2">Please correct the following errors:</p>
            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.purchases.store') }}"
          class="space-y-6">
        @csrf

        {{-- Purchase Information --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-5">
                Purchase Information
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Purchase Number *
                    </label>
                    <input type="text"
                           name="purchase_number"
                           value="{{ old('purchase_number') }}"
                           required
                           maxlength="50"
                           placeholder="PO-2026-0001"
                           class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Branch *
                    </label>
                    <select name="branch_id"
                            x-model="branchId"
                            @change="filterWarehouses()"
                            required
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select Branch</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}"
                                @selected(old('branch_id') == $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Warehouse *
                    </label>
                    <select name="warehouse_id"
                            x-model="warehouseId"
                            required
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select Warehouse</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}"
                                    data-branch-id="{{ $warehouse->branch_id }}"
                                    @selected(old('warehouse_id') == $warehouse->id)>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Supplier *
                    </label>
                    <select name="supplier_id"
                            required
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select Supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected(old('supplier_id') == $supplier->id)>
                                {{ $supplier->supplier_code }} - {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Purchase Date *
                    </label>
                    <input type="date"
                           name="purchase_date"
                           value="{{ old('purchase_date', now()->format('Y-m-d')) }}"
                           required
                           class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Expected Delivery Date
                    </label>
                    <input type="date"
                           name="expected_delivery_date"
                           value="{{ old('expected_delivery_date') }}"
                           class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Currency *
                    </label>
                    <select name="currency"
                            x-model="currency"
                            required
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="USD">USD</option>
                        <option value="KHR">KHR</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Exchange Rate *
                    </label>
                    <input type="number"
                           name="exchange_rate"
                           x-model.number="exchangeRate"
                           value="{{ old('exchange_rate', 1) }}"
                           min="0.000001"
                           step="0.000001"
                           required
                           class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

            </div>
        </div>

        {{-- Purchase Items --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">
                        Purchase Items
                    </h2>
                    <p class="text-sm text-gray-500">
                        Add ingredients or product variations to purchase.
                    </p>
                </div>

                <button type="button"
                        @click="addItem()"
                        class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                    + Add Item
                </button>
            </div>

            <div class="space-y-4">
                <template x-for="(item, index) in items" :key="item.key">
                    <div class="border border-gray-200 rounded-xl p-4">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-gray-700">
                                Item <span x-text="index + 1"></span>
                            </h3>

                            <button type="button"
                                    @click="removeItem(index)"
                                    :disabled="items.length === 1"
                                    class="text-red-600 hover:text-red-800 disabled:opacity-40 disabled:cursor-not-allowed">
                                Remove
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">

                            <div class="lg:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Inventory Item *
                                </label>

                                <select :name="`items[${index}][inventory_item_id]`"
                                        x-model="item.inventory_item_id"
                                        @change="updateItem(index)"
                                        required
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select Item</option>
                                    @foreach($inventoryItems as $inventoryItem)
                                        <option value="{{ $inventoryItem->id }}"
                                                data-name="{{ $inventoryItem->name }}"
                                                data-sku="{{ $inventoryItem->sku ?? '' }}"
                                                data-unit="{{ $inventoryItem->unit?->abbreviation ?? '' }}"
                                                data-source="{{ $inventoryItem->ingredient?->name ?? $inventoryItem->productVariation?->product?->name ?? '' }}">
                                            {{ $inventoryItem->name }}
                                            ({{ $inventoryItem->sku ?? 'No SKU' }})
                                        </option>
                                    @endforeach
                                </select>

                                <p class="text-xs text-gray-500 mt-1"
                                   x-show="item.source"
                                   x-text="item.source"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Quantity *
                                </label>
                                <input type="number"
                                       :name="`items[${index}][ordered_quantity]`"
                                       x-model.number="item.quantity"
                                       @input="calculate()"
                                       min="0.0001"
                                       step="0.0001"
                                       required
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">

                                <p class="text-xs text-gray-500 mt-1"
                                   x-text="item.unit || 'Unit'"></p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Unit Cost *
                                </label>
                                <input type="number"
                                       :name="`items[${index}][unit_cost]`"
                                       x-model.number="item.unit_cost"
                                       @input="calculate()"
                                       min="0"
                                       step="0.0001"
                                       required
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Discount
                                </label>
                                <input type="number"
                                       :name="`items[${index}][discount_amount]`"
                                       x-model.number="item.discount"
                                       @input="calculate()"
                                       min="0"
                                       step="0.0001"
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Tax
                                </label>
                                <input type="number"
                                       :name="`items[${index}][tax_amount]`"
                                       x-model.number="item.tax"
                                       @input="calculate()"
                                       min="0"
                                       step="0.0001"
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="md:col-span-2 lg:col-span-5">
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Item Notes
                                </label>
                                <input type="text"
                                       :name="`items[${index}][notes]`"
                                       x-model="item.notes"
                                       maxlength="1000"
                                       placeholder="Optional item notes"
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end">
                            <p class="text-sm text-gray-600">
                                Line Total:
                                <span class="font-semibold text-gray-900"
                                      x-text="formatMoney(lineTotal(item))"></span>
                                <span x-text="currency"></span>
                            </p>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Purchase Summary --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    Additional Information
                </h2>

                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Purchase Notes
                </label>
                <textarea name="notes"
                          rows="5"
                          placeholder="Additional purchase information..."
                          class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    Purchase Summary
                </h2>

                <div class="space-y-4">

                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Subtotal</span>
                        <span class="font-medium" x-text="formatMoney(subtotal)"></span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Overall Discount
                        </label>
                        <input type="number"
                               name="discount_amount"
                               x-model.number="discountAmount"
                               @input="calculate()"
                               min="0"
                               step="0.0001"
                               value="{{ old('discount_amount', 0) }}"
                               class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Overall Tax
                        </label>
                        <input type="number"
                               name="tax_amount"
                               x-model.number="taxAmount"
                               @input="calculate()"
                               min="0"
                               step="0.0001"
                               value="{{ old('tax_amount', 0) }}"
                               class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Shipping Amount
                        </label>
                        <input type="number"
                               name="shipping_amount"
                               x-model.number="shippingAmount"
                               @input="calculate()"
                               min="0"
                               step="0.0001"
                               value="{{ old('shipping_amount', 0) }}"
                               class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="border-t border-gray-200 pt-4 flex justify-between items-center">
                        <span class="text-base font-bold text-gray-800">
                            Grand Total
                        </span>
                        <span class="text-xl font-bold text-indigo-600">
                            <span x-text="formatMoney(grandTotal)"></span>
                            <span x-text="currency"></span>
                        </span>
                    </div>

                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col sm:flex-row justify-end gap-3">
            <a href="{{ route('admin.purchases.index') }}"
               class="px-5 py-2.5 text-center bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                Cancel
            </a>

            <button type="submit"
                    class="px-5 py-2.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                Save Purchase
            </button>
        </div>

    </form>
</div>


<script>
    function purchaseForm() {
        const oldItems = @js(old('items', []));

        return {
            branchId: @js(old('branch_id', '')),
            warehouseId: @js(old('warehouse_id', '')),
            currency: @js(old('currency', 'USD')),
            exchangeRate: Number(@js(old('exchange_rate', 1))),

            discountAmount: Number(@js(old('discount_amount', 0))),
            taxAmount: Number(@js(old('tax_amount', 0))),
            shippingAmount: Number(@js(old('shipping_amount', 0))),

            items: oldItems.length
                ? oldItems.map((item, index) => ({
                    key: index + 1,
                    inventory_item_id: String(item.inventory_item_id ?? ''),
                    quantity: Number(item.ordered_quantity ?? 1),
                    unit_cost: Number(item.unit_cost ?? 0),
                    discount: Number(item.discount_amount ?? 0),
                    tax: Number(item.tax_amount ?? 0),
                    notes: item.notes ?? '',
                    name: '',
                    source: '',
                    unit: ''
                }))
                : [{
                    key: 1,
                    inventory_item_id: '',
                    quantity: 1,
                    unit_cost: 0,
                    discount: 0,
                    tax: 0,
                    notes: '',
                    name: '',
                    source: '',
                    unit: ''
                }],

            nextKey: Math.max(2, oldItems.length + 1),

            subtotal: 0,
            grandTotal: 0,

            init() {
                this.filterWarehouses();

                this.$nextTick(() => {
                    this.items.forEach((item, index) => {
                        this.updateItem(index);
                    });

                    this.calculate();
                });
            },

            addItem() {
                this.items.push({
                    key: this.nextKey++,
                    inventory_item_id: '',
                    quantity: 1,
                    unit_cost: 0,
                    discount: 0,
                    tax: 0,
                    notes: '',
                    name: '',
                    source: '',
                    unit: ''
                });

                this.calculate();
            },

            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                    this.calculate();
                }
            },

            updateItem(index) {
                const item = this.items[index];

                if (!item) return;

                const select = document.querySelector(
                    `[name="items[${index}][inventory_item_id]"]`
                );

                const option = select?.selectedOptions[0];

                item.name = option?.dataset.name || '';
                item.source = option?.dataset.source || '';
                item.unit = option?.dataset.unit || '';

                this.calculate();
            },

            filterWarehouses() {
                const select = document.querySelector(
                    'select[name="warehouse_id"]'
                );

                if (!select) return;

                Array.from(select.options).forEach(option => {
                    if (!option.value) {
                        option.hidden = false;
                        option.disabled = false;
                        return;
                    }

                    const matches =
                        this.branchId !== '' &&
                        option.dataset.branchId === String(this.branchId);

                    option.hidden = !matches;
                    option.disabled = !matches;
                });

                const selectedOption = select.selectedOptions[0];

                if (
                    selectedOption &&
                    selectedOption.value &&
                    (
                        this.branchId === '' ||
                        selectedOption.dataset.branchId !== String(this.branchId)
                    )
                ) {
                    this.warehouseId = '';
                }

                select.value = this.warehouseId;
            },

            lineTotal(item) {
                const quantity = Math.max(0, Number(item.quantity) || 0);
                const cost = Math.max(0, Number(item.unit_cost) || 0);
                const discount = Math.max(0, Number(item.discount) || 0);
                const tax = Math.max(0, Number(item.tax) || 0);

                return Math.max(
                    0,
                    quantity * cost - discount + tax
                );
            },

            calculate() {
                const itemGross = this.items.reduce((total, item) => {
                    return total +
                        (
                            Math.max(0, Number(item.quantity) || 0) *
                            Math.max(0, Number(item.unit_cost) || 0)
                        );
                }, 0);

                const itemDiscount = this.items.reduce((total, item) => {
                    return total + Math.max(
                        0,
                        Number(item.discount) || 0
                    );
                }, 0);

                const itemTax = this.items.reduce((total, item) => {
                    return total + Math.max(
                        0,
                        Number(item.tax) || 0
                    );
                }, 0);

                this.subtotal = itemGross;

                const totalDiscount =
                    itemDiscount +
                    Math.max(0, Number(this.discountAmount) || 0);

                const totalTax =
                    itemTax +
                    Math.max(0, Number(this.taxAmount) || 0);

                this.grandTotal = Math.max(
                    0,
                    this.subtotal -
                    totalDiscount +
                    totalTax +
                    Math.max(0, Number(this.shippingAmount) || 0)
                );
            },

            formatMoney(value) {
                return Number(value || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 4
                });
            }
        };
    }
</script>

@endsection