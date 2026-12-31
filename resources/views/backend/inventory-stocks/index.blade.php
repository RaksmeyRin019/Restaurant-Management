
@extends('layouts.backend.app')

@section('title', 'Inventory Stocks')

@section('content')
<div class="w-full space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Inventory Stocks
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                View current inventory quantities by warehouse.
            </p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
        <form method="GET"
              action="{{ route('admin.inventory-stocks.index') }}"
              class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Search
                </label>

                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search item or warehouse..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Warehouse
                </label>

                <select
                    name="warehouse_id"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
                >
                    <option value="">All Warehouses</option>

                    @foreach($warehouses as $warehouse)
                        <option
                            value="{{ $warehouse->id }}"
                            @selected(request('warehouse_id') == $warehouse->id)
                        >
                            {{ $warehouse->name }}
                            ({{ $warehouse->warehouse_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Stock Status
                </label>

                <select
                    name="stock_status"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
                >
                    <option value="">All Stock</option>

                    <option value="positive"
                        @selected(request('stock_status') === 'positive')>
                        Available Stock
                    </option>

                    <option value="zero"
                        @selected(request('stock_status') === 'zero')>
                        Zero Stock
                    </option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg px-4 py-2.5 text-sm font-medium transition"
                >
                    Search
                </button>

                <a
                    href="{{ route('admin.inventory-stocks.index') }}"
                    class="flex-1 text-center bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg px-4 py-2.5 text-sm font-medium transition"
                >
                    Reset
                </a>
            </div>

        </form>
    </div>

    {{-- Stock Records --}}
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">

        <div class="px-5 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-800">
                Stock Records
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Inventory quantities across your warehouses.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">#</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Inventory Item</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Warehouse</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Branch</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Quantity</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Unit</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Average Cost</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Total Value</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse($stocks as $stock)

                        @php
                            $quantity = (float) $stock->quantity;
                            $averageCost = (float) $stock->average_cost;
                            $totalValue = $quantity * $averageCost;
                            $item = $stock->inventoryItem;
                        @endphp

                        <tr class="hover:bg-gray-50 transition">

                            <td class="px-5 py-4 text-sm text-gray-500">
                                {{ $stocks->firstItem() + $loop->index }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="text-sm font-semibold text-gray-800">
                                    {{ $item?->name ?? 'N/A' }}
                                </div>

                                <div class="text-xs text-gray-500 mt-1">
                                    {{ $item?->item_type === 'ingredient' ? 'Ingredient' : 'Product' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-700">
                                {{ $stock->warehouse?->name ?? 'N/A' }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-700">
                                {{ $stock->warehouse?->branch?->name ?? 'N/A' }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                <span class="text-sm font-semibold text-gray-800">
                                    {{ number_format($quantity, 4) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ $item?->unit?->abbreviation ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700">
                                {{ number_format($averageCost, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-semibold text-gray-800">
                                {{ number_format($totalValue, 4) }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                <a
                                    href="{{ route('admin.inventory-stocks.show', $stock->id) }}"
                                    class="inline-flex items-center px-3 py-2 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 text-sm font-medium transition"
                                >
                                    View
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center">
                                <div class="text-gray-400 text-3xl mb-3">
                                    📦
                                </div>

                                <p class="text-sm font-medium text-gray-700">
                                    No inventory stock records found.
                                </p>

                                <p class="text-xs text-gray-500 mt-1">
                                    Stock records will appear when inventory is received.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-gray-200">
            {{ $stocks->links() }}
        </div>

    </div>
</div>
@endsection
