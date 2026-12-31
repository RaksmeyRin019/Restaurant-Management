@extends('layouts.backend.app')

@section('title', 'Create Purchase Receipt')

@section('content')
<div class="max-w-7xl mx-auto space-y-6"
     x-data="purchaseReceiptForm()">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Create Purchase Receipt</h1>
            <p class="text-sm text-gray-500 mt-1">
                Record goods physically received from a supplier.
            </p>
        </div>

        <a href="{{ route('admin.purchase-receipts.index') }}"
           class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
            Back
        </a>
    </div>

    {{-- Validation Errors --}}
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
          action="{{ route('admin.purchase-receipts.store') }}"
          class="space-y-6">

        @csrf

        {{-- Receipt Information --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-5">
                Receipt Information
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Purchase Order *
                    </label>

                    <select name="purchase_id"
                            x-model="purchaseId"
                            @change="loadPurchase()"
                            required
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">

                        <option value="">Select Purchase</option>

                        @foreach($purchases as $purchase)
                            <option value="{{ $purchase->id }}"
                                    data-branch="{{ $purchase->branch?->name }}"
                                    data-supplier="{{ $purchase->supplier?->name }}"
                                    data-warehouse="{{ $purchase->warehouse_id }}"
                                    data-items="{{ json_encode($purchase->items->map(fn($item) => [
                                        'id' => $item->id,
                                        'inventory_item_id' => $item->inventory_item_id,
                                        'name' => $item->item_name,
                                        'sku' => $item->item_sku,
                                        'ordered' => (float) $item->ordered_quantity,
                                        'received' => (float) $item->received_quantity,
                                        'unit' => $item->inventoryItem?->unit?->abbreviation ?? '',
                                        'unit_cost' => (float) $item->unit_cost,
                                    ])) }}"
                                @selected(old('purchase_id') == $purchase->id)>
                                {{ $purchase->purchase_number }}
                                - {{ $purchase->supplier?->name }}
                            </option>
                        @endforeach
                    </select>

                    @if($purchases->isEmpty())
                        <p class="text-xs text-red-500 mt-1">
                            No approved or partially received purchases are available.
                        </p>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Receipt Number *
                    </label>

                    <input type="text"
                           name="receipt_number"
                           value="{{ old('receipt_number') }}"
                           maxlength="50"
                           required
                           placeholder="GRN-2026-0001"
                           class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Received Date *
                    </label>

                    <input type="date"
                           name="received_date"
                           value="{{ old('received_date', now()->format('Y-m-d')) }}"
                           required
                           class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Receiving Warehouse *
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
                                - {{ $warehouse->branch?->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Supplier Delivery Note
                    </label>

                    <input type="text"
                           name="supplier_delivery_note"
                           value="{{ old('supplier_delivery_note') }}"
                           maxlength="100"
                           placeholder="Supplier delivery reference"
                           class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

            </div>

            {{-- Purchase Summary --}}
            <div x-show="purchaseId"
                 x-cloak
                 class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">

                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-xs text-gray-500">Supplier</p>
                    <p class="font-semibold text-gray-800"
                       x-text="supplierName || '-'"></p>
                </div>

                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-xs text-gray-500">Branch</p>
                    <p class="font-semibold text-gray-800"
                       x-text="branchName || '-'"></p>
                </div>
            </div>
        </div>

        {{-- Received Items --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">

            <div class="mb-5">
                <h2 class="text-lg font-semibold text-gray-800">
                    Received Items
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Enter the physical quantity received and divide it into accepted and rejected quantities.
                </p>
            </div>

            <div x-show="!purchaseId"
                 class="text-center py-10 border border-dashed border-gray-300 rounded-xl">
                <p class="text-gray-500 font-medium">
                    Select a purchase order to load its items.
                </p>
            </div>

            <div x-show="purchaseId && items.length === 0"
                 class="text-center py-10 border border-dashed border-gray-300 rounded-xl">
                <p class="text-gray-500 font-medium">
                    No outstanding purchase items are available.
                </p>
            </div>

            <div x-show="items.length > 0"
                 class="space-y-4">

                <template x-for="(item, index) in items" :key="item.id">

                    <div class="border border-gray-200 rounded-xl p-4">

                        <input type="hidden"
                               :name="`items[${index}][purchase_item_id]`"
                               :value="item.id">

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">

                            <div>
                                <h3 class="font-semibold text-gray-800"
                                    x-text="item.name"></h3>

                                <p class="text-xs text-gray-500 mt-1">
                                    SKU:
                                    <span x-text="item.sku || '-'"></span>
                                    <span class="mx-1">|</span>
                                    Unit:
                                    <span x-text="item.unit || '-'"></span>
                                </p>
                            </div>

                            <div class="text-sm text-gray-600">
                                Ordered:
                                <span class="font-semibold"
                                      x-text="formatQuantity(item.ordered)"></span>

                                <span class="mx-1">|</span>

                                Previously Received:
                                <span class="font-semibold"
                                      x-text="formatQuantity(item.received)"></span>

                                <span class="mx-1">|</span>

                                Remaining:
                                <span class="font-semibold text-indigo-600"
                                      x-text="formatQuantity(item.remaining)"></span>
                            </div>

                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Received Quantity *
                                </label>

                                <input type="number"
                                       :name="`items[${index}][received_quantity]`"
                                       x-model.number="item.received_quantity"
                                       @input="calculateItem(index)"
                                       min="0.0001"
                                       :max="item.remaining"
                                       step="0.0001"
                                       required
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">

                                <p class="text-xs text-gray-500 mt-1">
                                    Physical quantity received.
                                </p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Accepted Quantity *
                                </label>

                                <input type="number"
                                       :name="`items[${index}][accepted_quantity]`"
                                       x-model.number="item.accepted_quantity"
                                       @input="calculateItem(index)"
                                       min="0"
                                       step="0.0001"
                                       required
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">

                                <p class="text-xs text-green-600 mt-1">
                                    Added to inventory when completed.
                                </p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Rejected Quantity *
                                </label>

                                <input type="number"
                                       :name="`items[${index}][rejected_quantity]`"
                                       x-model.number="item.rejected_quantity"
                                       @input="calculateItem(index)"
                                       min="0"
                                       step="0.0001"
                                       required
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">

                                <p class="text-xs text-red-600 mt-1">
                                    Recorded but not added to stock.
                                </p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Unit Cost *
                                </label>

                                <input type="number"
                                       :name="`items[${index}][unit_cost]`"
                                       x-model.number="item.unit_cost"
                                       min="0"
                                       step="0.0001"
                                       required
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                            <div class="sm:col-span-2 lg:col-span-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Rejection Reason
                                </label>

                                <textarea :name="`items[${index}][rejection_reason]`"
                                          x-model="item.rejection_reason"
                                          rows="2"
                                          placeholder="Explain why any quantity was rejected..."
                                          class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                            </div>

                            <div class="sm:col-span-2 lg:col-span-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Item Notes
                                </label>

                                <input type="text"
                                       :name="`items[${index}][notes]`"
                                       x-model="item.notes"
                                       placeholder="Optional notes"
                                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            </div>

                        </div>

                        <div class="mt-4 flex flex-col sm:flex-row sm:justify-between gap-2 text-sm">

                            <p>
                                Quantity Check:
                                <span :class="item.valid ? 'text-green-600' : 'text-red-600'"
                                      class="font-semibold"
                                      x-text="item.valid ? 'Valid' : 'Accepted + Rejected must equal Received'">
                                </span>
                            </p>

                            <p class="text-gray-600">
                                Accepted:
                                <span class="font-semibold text-green-700"
                                      x-text="formatQuantity(item.accepted_quantity)"></span>

                                <span class="mx-1">|</span>

                                Rejected:
                                <span class="font-semibold text-red-700"
                                      x-text="formatQuantity(item.rejected_quantity)"></span>
                            </p>

                        </div>

                    </div>

                </template>
            </div>

        </div>

        {{-- Receipt Summary --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    Receipt Notes
                </h2>

                <label class="block text-sm font-medium text-gray-700 mb-1">
                    General Notes
                </label>

                <textarea name="notes"
                          rows="5"
                          placeholder="Additional delivery information..."
                          class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    Receiving Summary
                </h2>

                <div class="space-y-4">

                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Total Received</span>
                        <span class="font-semibold"
                              x-text="formatQuantity(totalReceived)"></span>
                    </div>

                    <div class="flex justify-between text-sm">
                        <span class="text-green-700">Total Accepted</span>
                        <span class="font-semibold text-green-700"
                              x-text="formatQuantity(totalAccepted)"></span>
                    </div>

                    <div class="flex justify-between text-sm">
                        <span class="text-red-700">Total Rejected</span>
                        <span class="font-semibold text-red-700"
                              x-text="formatQuantity(totalRejected)"></span>
                    </div>

                    <div class="border-t border-gray-200 pt-4">
                        <p class="text-sm text-gray-500">
                            Inventory Update
                        </p>
                        <p class="font-semibold text-gray-800 mt-1">
                            Only accepted quantities will increase inventory when this receipt is completed.
                        </p>
                    </div>

                    <div x-show="items.length > 0 && !allValid"
                         class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                        Please correct the quantity differences before saving.
                    </div>

                </div>
            </div>

        </div>

        {{-- Actions --}}
        <div class="flex flex-col sm:flex-row justify-end gap-3">

            <a href="{{ route('admin.purchase-receipts.index') }}"
               class="px-5 py-2.5 text-center bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                Cancel
            </a>

            <button type="submit"
                    :disabled="items.length === 0 || !allValid"
                    class="px-5 py-2.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed">
                Save Receipt as Draft
            </button>

        </div>

    </form>
</div>

<script>
    function purchaseReceiptForm() {
        return {
            purchaseId: @js(old('purchase_id', '')),
            warehouseId: @js(old('warehouse_id', '')),

            branchName: '',
            supplierName: '',

            items: [],

            totalReceived: 0,
            totalAccepted: 0,
            totalRejected: 0,

            get allValid() {
                return this.items.length > 0 &&
                    this.items.every(item => item.valid);
            },

            init() {
                if (this.purchaseId) {
                    this.loadPurchase();
                }
            },

            loadPurchase() {
                const select = document.querySelector(
                    'select[name="purchase_id"]'
                );

                const option = select?.selectedOptions[0];

                this.items = [];
                this.totalReceived = 0;
                this.totalAccepted = 0;
                this.totalRejected = 0;

                if (!option || !option.value) {
                    this.branchName = '';
                    this.supplierName = '';
                    return;
                }

                this.branchName = option.dataset.branch || '';
                this.supplierName = option.dataset.supplier || '';

                if (!this.warehouseId) {
                    this.warehouseId = option.dataset.warehouse || '';
                }

                let purchaseItems = [];

                try {
                    purchaseItems = JSON.parse(option.dataset.items || '[]');
                } catch (error) {
                    console.error('Unable to load purchase items.', error);
                }

                const oldItems = @js(old('items', []));

                this.items = purchaseItems
                    .filter(item => Number(item.ordered) > Number(item.received))
                    .map(item => {
                        const remaining = Math.max(
                            0,
                            Number(item.ordered) - Number(item.received)
                        );

                        const oldItem = oldItems.find(
                            old => String(old.purchase_item_id) === String(item.id)
                        );

                        const received = oldItem
                            ? Number(oldItem.received_quantity || 0)
                            : 0;

                        const accepted = oldItem
                            ? Number(oldItem.accepted_quantity || 0)
                            : 0;

                        const rejected = oldItem
                            ? Number(oldItem.rejected_quantity || 0)
                            : 0;

                        return {
                            id: item.id,
                            inventory_item_id: item.inventory_item_id,
                            name: item.name,
                            sku: item.sku,
                            unit: item.unit,
                            ordered: Number(item.ordered),
                            received: Number(item.received),
                            remaining: remaining,
                            received_quantity: received,
                            accepted_quantity: accepted,
                            rejected_quantity: rejected,
                            unit_cost: oldItem
                                ? Number(oldItem.unit_cost || 0)
                                : Number(item.unit_cost || 0),
                            rejection_reason: oldItem?.rejection_reason || '',
                            notes: oldItem?.notes || '',
                            valid: false
                        };
                    });

                this.calculate();
            },

            calculateItem(index) {
                const item = this.items[index];

                if (!item) return;

                const received = Number(item.received_quantity) || 0;
                const accepted = Number(item.accepted_quantity) || 0;
                const rejected = Number(item.rejected_quantity) || 0;

                item.valid =
                    received > 0 &&
                    accepted >= 0 &&
                    rejected >= 0 &&
                    received <= item.remaining &&
                    Math.abs(received - accepted - rejected) < 0.00005;

                this.calculate();
            },

            calculate() {
                this.totalReceived = 0;
                this.totalAccepted = 0;
                this.totalRejected = 0;

                this.items.forEach((item, index) => {
                    const received = Number(item.received_quantity) || 0;
                    const accepted = Number(item.accepted_quantity) || 0;
                    const rejected = Number(item.rejected_quantity) || 0;

                    this.totalReceived += received;
                    this.totalAccepted += accepted;
                    this.totalRejected += rejected;

                    this.calculateItemValidity(item);
                });
            },

            calculateItemValidity(item) {
                const received = Number(item.received_quantity) || 0;
                const accepted = Number(item.accepted_quantity) || 0;
                const rejected = Number(item.rejected_quantity) || 0;

                item.valid =
                    received > 0 &&
                    accepted >= 0 &&
                    rejected >= 0 &&
                    received <= item.remaining &&
                    Math.abs(received - accepted - rejected) < 0.00005;
            },

            formatQuantity(value) {
                return Number(value || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 4
                });
            }
        };
    }
</script>

@endsection
