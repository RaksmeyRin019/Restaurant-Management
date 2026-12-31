@extends('layouts.backend.app')

@section('title', 'Edit Stock Adjustment')

@section('content')
<div class="space-y-6" x-data="stockAdjustmentEditForm()">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Edit Stock Adjustment
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Update draft inventory counts and adjustment information.
            </p>
        </div>

        <a href="{{ route('admin.stock-adjustments.show', $adjustment->id) }}"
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
          action="{{ route('admin.stock-adjustments.update', $adjustment->id) }}"
          @submit="if (!items.length) { $event.preventDefault(); alert('Please add at least one inventory item.'); }">

        @csrf
        @method('PUT')

        {{-- Adjustment Information --}}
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
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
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
                           value="{{ old('adjustment_number', $adjustment->adjustment_number) }}"
                           required
                           maxlength="50"
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Reason
                    </label>

                    <select name="reason"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                        <option value="">Select Reason</option>

                        @foreach([
                            'Physical Count',
                            'Damaged',
                            'Expired',
                            'Lost',
                            'Waste',
                            'Other'
                        ] as $reason)
                            <option value="{{ $reason }}"
                                @selected(old('reason', $adjustment->reason) === $reason)>
                                {{ $reason }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">
                        Notes
                    </label>

                    <textarea name="notes"
                              rows="2"
                              class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('notes', $adjustment->notes) }}</textarea>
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
                        Update counted quantities for this adjustment.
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
                                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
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

                            {{-- Notes --}}
                            <div class="md:col-span-2 xl:col-span-3">
                                <label class="mb-2 block text-sm font-medium text-slate-700">
                                    Item Notes
                                </label>

                                <input type="text"
                                       :name="`items[${index}][notes]`"
                                       x-model="item.notes"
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

            <a href="{{ route('admin.stock-adjustments.show', $adjustment->id) }}"
               class="rounded-xl border border-slate-300 px-6 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                Update Draft
            </button>

        </div>

    </form>
</div>

<script>
    function stockAdjustmentEditForm() {
        return {
            warehouseId: @js(old('warehouse_id', $adjustment->warehouse_id)),

            items: [],
            nextKey: 1,

            inventoryItems: @js($inventoryItems->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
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
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Unable to retrieve warehouse stock.');
                    }

                    const result = await response.json();

                    if (
                        this.warehouseId !== selectedWarehouse ||
                        item.inventory_item_id !== selectedInventoryItem
                    ) {
                        return;
                    }

                    item.system_quantity = Number(result.data.system_quantity ?? 0);
                    item.counted_quantity = Number(result.data.system_quantity ?? 0);
                    item.unit_cost = Number(result.data.unit_cost ?? 0);

                } catch (error) {
                    console.error(error);
                    alert('Unable to retrieve stock quantity. Please try again.');

                } finally {
                    item.loading = false;
                }
            },

            difference(item) {
                return Number((
                    Number(item.counted_quantity || 0) -
                    Number(item.system_quantity || 0)
                ).toFixed(4));
            },

            get positiveCount() {
                return this.items.filter(item => this.difference(item) > 0).length;
            },

            get negativeCount() {
                return this.items.filter(item => this.difference(item) < 0).length;
            },

            init() {
                const existingItems = @js(
                    $adjustment->items->map(fn ($item) => [
                        'inventory_item_id' => (string) $item->inventory_item_id,
                        'system_quantity' => (float) $item->system_quantity,
                        'counted_quantity' => (float) $item->counted_quantity,
                        'unit_cost' => (float) $item->unit_cost,
                        'notes' => $item->notes,
                    ])->values()
                );

                const oldItems = @js(old('items', []));

                const sourceItems = Object.keys(oldItems).length
                    ? oldItems
                    : existingItems;

                sourceItems.forEach(item => {
                    this.items.push({
                        key: this.nextKey++,
                        inventory_item_id: String(item.inventory_item_id),
                        system_quantity: Number(item.system_quantity ?? 0),
                        counted_quantity: Number(item.counted_quantity ?? 0),
                        unit_cost: Number(item.unit_cost ?? 0),
                        notes: item.notes ?? '',
                        loading: false,
                    });
                });

                this.$watch('warehouseId', (newValue, oldValue) => {
                    if (String(newValue) !== String(oldValue)) {
                        this.items.forEach(item => {
                            item.system_quantity = 0;
                            item.counted_quantity = 0;
                            item.unit_cost = 0;
                        });
                    }
                });

                if (this.items.length === 0) {
                    this.addItem();
                }
            }
        };
    }
</script>
@endsection
