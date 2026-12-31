@extends('layouts.backend.app')

@section('title', 'Create Stock Adjustment')

@section('content')
<div class="space-y-6" x-data="stockAdjustmentForm()">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Create Stock Adjustment
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Record physical stock counts and inventory differences.
            </p>
        </div>

        <a href="{{ route('admin.stock-adjustments.index') }}"
           class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
            Back
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4">
            <p class="mb-2 text-sm font-semibold text-red-700">
                Please correct the following errors:
            </p>
            <ul class="list-inside list-disc space-y-1 text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.stock-adjustments.store') }}"
          @submit="if (!items.length) { $event.preventDefault(); alert('Please add at least one inventory item.'); }">

        @csrf

        {{-- General Information --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-slate-800">
                Adjustment Information
            </h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Warehouse <span class="text-red-500">*</span>
                    </label>

                    <select name="warehouse_id"
                            x-model="warehouseId"
                            required
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:outline-none">
                        <option value="">Select Warehouse</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}">
                                {{ $warehouse->name }} - {{ $warehouse->branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Adjustment Number <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="adjustment_number"
                           value="{{ old('adjustment_number') }}"
                           required
                           maxlength="50"
                           placeholder="e.g. ADJ-2026-001"
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:outline-none">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Reason
                    </label>

                    <select name="reason"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:outline-none">
                        <option value="">Select Reason</option>
                        <option value="Physical Count">Physical Count</option>
                        <option value="Damaged">Damaged</option>
                        <option value="Expired">Expired</option>
                        <option value="Lost">Lost</option>
                        <option value="Waste">Waste</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Notes
                    </label>

                    <textarea name="notes"
                              rows="2"
                              placeholder="Additional information..."
                              class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:outline-none">{{ old('notes') }}</textarea>
                </div>

            </div>
        </div>

        {{-- Inventory Items --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">
                        Inventory Count
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Select items and enter their physically counted quantities.
                    </p>
                </div>

                <button type="button"
                        @click="addItem()"
                        class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                    + Add Item
                </button>
            </div>

            <div class="space-y-4">

                <template x-for="(item, index) in items" :key="item.key">
                    <div class="rounded-xl border border-slate-200 p-4">

                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-700">
                                Item <span x-text="index + 1"></span>
                            </h3>

                            <button type="button"
                                    @click="removeItem(index)"
                                    class="text-sm font-semibold text-red-600 hover:text-red-700">
                                Remove
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

                            {{-- Inventory Item --}}
                            <div class="xl:col-span-2">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Inventory Item
                                </label>

                                <select
                                    :name="`items[${index}][inventory_item_id]`"
                                    x-model="item.inventory_item_id"
                                    @change="selectInventoryItem(index)"
                                    required
                                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                                    <option value="">Select Inventory Item</option>

                                    @foreach($inventoryItems as $inventoryItem)
                                        <option value="{{ $inventoryItem->id }}">
                                            {{ $inventoryItem->name }}
                                            ({{ $inventoryItem->unit?->abbreviation ?? '' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- System Quantity --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    System Quantity
                                </label>

                                <input type="number"
                                       :value="item.system_quantity"
                                       readonly
                                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                            </div>

                            {{-- Counted Quantity --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Counted Quantity
                                </label>

                                <input type="number"
                                       step="0.0001"
                                       min="0"
                                       :name="`items[${index}][counted_quantity]`"
                                       x-model.number="item.counted_quantity"
                                       required
                                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                            </div>

                            {{-- Difference --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Difference
                                </label>

                                <input type="text"
                                       :value="difference(item)"
                                       readonly
                                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold"
                                       :class="{
                                           'text-emerald-600': difference(item) > 0,
                                           'text-red-600': difference(item) < 0,
                                           'text-slate-600': difference(item) === 0
                                       }">
                            </div>

                            {{-- Unit Cost --}}
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Unit Cost
                                </label>

                                <input type="number"
                                       step="0.0001"
                                       min="0"
                                       :name="`items[${index}][unit_cost]`"
                                       x-model.number="item.unit_cost"
                                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                            </div>

                            {{-- Item Notes --}}
                            <div class="md:col-span-2 xl:col-span-3">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Item Notes
                                </label>

                                <input type="text"
                                       :name="`items[${index}][notes]`"
                                       x-model="item.notes"
                                       placeholder="Optional item notes..."
                                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                            </div>

                        </div>
                    </div>
                </template>

                <div x-show="items.length === 0"
                     class="rounded-xl border-2 border-dashed border-slate-200 py-10 text-center">
                    <p class="text-sm text-slate-500">
                        No inventory items added.
                    </p>
                    <button type="button"
                            @click="addItem()"
                            class="mt-3 text-sm font-semibold text-emerald-600">
                        + Add your first item
                    </button>
                </div>

            </div>

            {{-- Summary --}}
            <div class="mt-6 grid grid-cols-1 gap-4 border-t border-slate-200 pt-5 sm:grid-cols-3">

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">Total Items</p>
                    <p class="mt-1 text-xl font-bold text-slate-800"
                       x-text="items.length"></p>
                </div>

                <div class="rounded-xl bg-emerald-50 p-4">
                    <p class="text-xs font-medium text-emerald-600">Stock Increases</p>
                    <p class="mt-1 text-xl font-bold text-emerald-700"
                       x-text="positiveCount"></p>
                </div>

                <div class="rounded-xl bg-red-50 p-4">
                    <p class="text-xs font-medium text-red-600">Stock Decreases</p>
                    <p class="mt-1 text-xl font-bold text-red-700"
                       x-text="negativeCount"></p>
                </div>

            </div>
        </div>

        {{-- Actions --}}
        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">

            <a href="{{ route('admin.stock-adjustments.index') }}"
               class="rounded-xl border border-slate-300 px-6 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                Save Draft
            </button>

        </div>

    </form>
</div>


<script>
    function stockAdjustmentForm() {
        return {
            warehouseId: @js(old('warehouse_id', '')),

            items: [],
            nextKey: 1,

            loading: false,

            inventoryItems: @js($inventoryItems->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'unit_cost' => 0,
            ])->values()),

            addItem() {
                this.items.push({
                    key: this.nextKey++,
                    inventory_item_id: '',
                    system_quantity: 0,
                    counted_quantity: 0,
                    unit_cost: 0,
                    notes: '',
                    loading: false,
                });
            },

            removeItem(index) {
                this.items.splice(index, 1);
            },

            async selectInventoryItem(index) {
                const item = this.items[index];

                // Reset previous values.
                item.system_quantity = 0;
                item.counted_quantity = 0;
                item.unit_cost = 0;

                if (!this.warehouseId || !item.inventory_item_id) {
                    return;
                }

                const selectedWarehouse = this.warehouseId;
                const selectedInventoryItem = item.inventory_item_id;

                item.loading = true;

                try {
                    const url = new URL(
                        @js(route('admin.stock-adjustments.item-stock')),
                        window.location.origin
                    );

                    url.searchParams.set('warehouse_id', selectedWarehouse);
                    url.searchParams.set('inventory_item_id', selectedInventoryItem);

                    const response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Unable to retrieve warehouse stock.');
                    }

                    const result = await response.json();

                    // Ignore response if selection changed while loading.
                    if (
                        this.warehouseId !== selectedWarehouse ||
                        item.inventory_item_id !== selectedInventoryItem
                    ) {
                        return;
                    }

                    item.system_quantity = Number(
                        result.data.system_quantity ?? 0
                    );

                    item.counted_quantity = Number(
                        result.data.system_quantity ?? 0
                    );

                    item.unit_cost = Number(
                        result.data.unit_cost ?? 0
                    );

                } catch (error) {
                    console.error(error);

                    alert(
                        'Unable to retrieve stock quantity. Please try again.'
                    );

                } finally {
                    item.loading = false;
                }
            },

            difference(item) {
                const counted = Number(item.counted_quantity || 0);
                const system = Number(item.system_quantity || 0);

                return Number((counted - system).toFixed(4));
            },

            get positiveCount() {
                return this.items.filter(
                    item => this.difference(item) > 0
                ).length;
            },

            get negativeCount() {
                return this.items.filter(
                    item => this.difference(item) < 0
                ).length;
            },

            init() {
                this.$watch('warehouseId', () => {
                    this.items.forEach(item => {
                        item.system_quantity = 0;
                        item.counted_quantity = 0;
                        item.unit_cost = 0;
                        item.loading = false;
                    });
                });

                this.addItem();
            }
        };
    }
</script>

@endsection
