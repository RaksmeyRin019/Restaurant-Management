
@extends('layouts.backend.app')

@section('title', 'Edit Stock Transfer')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div>
        <a href="{{ route('admin.stock-transfers.show', $transfer) }}"
           class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
            ← Back to Transfer
        </a>

        <h1 class="mt-3 text-2xl font-bold text-gray-900">Edit Stock Transfer</h1>
        <p class="mt-1 text-sm text-gray-500">
            Update draft transfer {{ $transfer->transfer_number }}.
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Please correct the following errors:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.stock-transfers.update', $transfer) }}"
          id="transferForm" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">Transfer Information</h2>

            <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        Transfer Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="transfer_number"
                           value="{{ old('transfer_number', $transfer->transfer_number) }}"
                           required maxlength="50"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('transfer_number')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">Notes</label>
                    <input type="text" name="notes"
                           value="{{ old('notes', $transfer->notes) }}"
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        From Warehouse <span class="text-red-500">*</span>
                    </label>
                    <select name="from_warehouse_id" id="fromWarehouse" required
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select source warehouse</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}"
                                @selected(old('from_warehouse_id', $transfer->from_warehouse_id) == $warehouse->id)>
                                {{ $warehouse->branch->name }} — {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('from_warehouse_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        To Warehouse <span class="text-red-500">*</span>
                    </label>
                    <select name="to_warehouse_id" id="toWarehouse" required
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select destination warehouse</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}"
                                @selected(old('to_warehouse_id', $transfer->to_warehouse_id) == $warehouse->id)>
                                {{ $warehouse->branch->name }} — {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('to_warehouse_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Transfer Items</h2>
                    <p class="text-sm text-gray-500">Update requested quantities and items.</p>
                </div>

                <button type="button" id="addItem"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + Add Item
                </button>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-xs font-semibold uppercase text-gray-500">
                            <th class="pb-3 pr-3">Inventory Item</th>
                            <th class="w-40 pb-3 pr-3">Requested Qty</th>
                            <th class="pb-3 pr-3">Notes</th>
                            <th class="w-20 pb-3 text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody id="itemsContainer">
                        @foreach (old('items', $transfer->items) as $index => $transferItem)
                            @php
                                $selectedItemId = old(
                                    "items.$index.inventory_item_id",
                                    $transferItem->inventory_item_id ?? null
                                );

                                $requestedQuantity = old(
                                    "items.$index.requested_quantity",
                                    $transferItem->requested_quantity ?? null
                                );

                                $itemNotes = old(
                                    "items.$index.notes",
                                    $transferItem->notes ?? null
                                );
                            @endphp

                            <tr class="item-row border-b border-gray-100">
                                <td class="py-3 pr-3">
                                    <select name="items[{{ $index }}][inventory_item_id]" required
                                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                                        <option value="">Select item</option>
                                        @foreach ($inventoryItems as $item)
                                            <option value="{{ $item->id }}"
                                                @selected($selectedItemId == $item->id)>
                                                {{ $item->name }} ({{ $item->unit->abbreviation ?? '' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>

                                <td class="py-3 pr-3">
                                    <input type="number"
                                           name="items[{{ $index }}][requested_quantity]"
                                           value="{{ $requestedQuantity }}"
                                           min="0.0001" step="0.0001" required
                                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                                           placeholder="0.0000">
                                </td>

                                <td class="py-3 pr-3">
                                    <input type="text"
                                           name="items[{{ $index }}][notes]"
                                           value="{{ $itemNotes }}"
                                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm"
                                           placeholder="Optional">
                                </td>

                                <td class="py-3 text-right">
                                    <button type="button"
                                            class="remove-item text-sm font-medium text-red-600 hover:text-red-800">
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @error('items')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.stock-transfers.show', $transfer) }}"
               class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Update Draft Transfer
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('itemsContainer');
    const addButton = document.getElementById('addItem');
    const fromWarehouse = document.getElementById('fromWarehouse');
    const toWarehouse = document.getElementById('toWarehouse');

    let rowIndex = {{ count(old('items', $transfer->items)) }};

    const itemOptions = {{ Illuminate\Support\Js::from(
        $inventoryItems->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'unit' => $item->unit->abbreviation ?? '',
            ];
        })->values()
    ) }};

    function createItemRow(index) {
        const row = document.createElement('tr');
        row.className = 'item-row border-b border-gray-100';

        const itemCell = document.createElement('td');
        itemCell.className = 'py-3 pr-3';

        const itemSelect = document.createElement('select');
        itemSelect.name = `items[${index}][inventory_item_id]`;
        itemSelect.required = true;
        itemSelect.className = 'w-full rounded-lg border-gray-300 text-sm shadow-sm';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select item';
        itemSelect.appendChild(placeholder);

        itemOptions.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = `${item.name} (${item.unit})`;
            itemSelect.appendChild(option);
        });

        itemCell.appendChild(itemSelect);

        const quantityCell = document.createElement('td');
        quantityCell.className = 'py-3 pr-3';

        const quantityInput = document.createElement('input');
        quantityInput.type = 'number';
        quantityInput.name = `items[${index}][requested_quantity]`;
        quantityInput.min = '0.0001';
        quantityInput.step = '0.0001';
        quantityInput.required = true;
        quantityInput.placeholder = '0.0000';
        quantityInput.className = 'w-full rounded-lg border-gray-300 text-sm shadow-sm';
        quantityCell.appendChild(quantityInput);

        const notesCell = document.createElement('td');
        notesCell.className = 'py-3 pr-3';

        const notesInput = document.createElement('input');
        notesInput.type = 'text';
        notesInput.name = `items[${index}][notes]`;
        notesInput.placeholder = 'Optional';
        notesInput.className = 'w-full rounded-lg border-gray-300 text-sm shadow-sm';
        notesCell.appendChild(notesInput);

        const actionCell = document.createElement('td');
        actionCell.className = 'py-3 text-right';

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'remove-item text-sm font-medium text-red-600 hover:text-red-800';
        removeButton.textContent = 'Remove';
        actionCell.appendChild(removeButton);

        row.append(itemCell, quantityCell, notesCell, actionCell);

        return row;
    }

    addButton.addEventListener('click', function () {
        container.appendChild(createItemRow(rowIndex++));
    });

    container.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-item');

        if (!button) return;

        const rows = container.querySelectorAll('.item-row');

        if (rows.length <= 1) {
            alert('At least one inventory item is required.');
            return;
        }

        button.closest('.item-row').remove();
    });

    document.getElementById('transferForm').addEventListener('submit', function (event) {
        if (fromWarehouse.value && fromWarehouse.value === toWarehouse.value) {
            event.preventDefault();
            alert('Source and destination warehouses must be different.');
        }
    });
});
</script>
@endsection
