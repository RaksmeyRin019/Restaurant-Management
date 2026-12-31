
@extends('layouts.backend.app')

@section('title', 'Low Stock Alerts')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-800">
            Low Stock Alerts
        </h1>
        <p class="mt-1 text-sm text-gray-500">
            Monitor ingredient inventory levels across your warehouses.
        </p>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

        <div class="rounded-xl border border-orange-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">
                Low Stock Items
            </p>
            <p class="mt-2 text-3xl font-bold text-orange-600">
                {{ number_format($lowStockCount) }}
            </p>
        </div>

        <div class="rounded-xl border border-red-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">
                Out of Stock Items
            </p>
            <p class="mt-2 text-3xl font-bold text-red-600">
                {{ number_format($outOfStockCount) }}
            </p>
        </div>

    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

        <form method="GET"
              action="{{ route('admin.low-stock-alerts.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-4">

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Ingredient name or SKU"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Branch
                </label>
                <select
                    name="branch_id"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All Branches</option>
                    @foreach($branches as $branch)
                        <option
                            value="{{ $branch->id }}"
                            @selected(($filters['branch_id'] ?? '') == $branch->id)
                        >
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Warehouse
                </label>
                <select
                    name="warehouse_id"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All Warehouses</option>
                    @foreach($warehouses as $warehouse)
                        <option
                            value="{{ $warehouse->id }}"
                            @selected(($filters['warehouse_id'] ?? '') == $warehouse->id)
                        >
                            {{ $warehouse->name }} - {{ $warehouse->branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    Filter
                </button>

                <a
                    href="{{ route('admin.low-stock-alerts.index') }}"
                    class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Reset
                </a>
            </div>

        </form>
    </div>

    {{-- Alerts table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Inventory Alerts
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Inventory Item
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Warehouse
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Current Stock
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Minimum Stock
                        </th>
                        <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse($alerts as $item)

                        @foreach($item->stocks as $stock)

                            @php
                                $minimumStock = (float) $item->ingredient->minimum_stock;
                                $quantity = (float) $stock->quantity;

                                if ($quantity > $minimumStock) {
                                    continue;
                                }

                                $outOfStock = $quantity <= 0;
                            @endphp

                            <tr class="hover:bg-gray-50">

                                <td class="px-5 py-4">
                                    <p class="font-medium text-gray-800">
                                        {{ $item->name }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{ $item->ingredient->sku }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-sm text-gray-600">
                                    {{ $stock->warehouse->name }}
                                    <p class="text-xs text-gray-400">
                                        {{ $stock->warehouse->branch->name }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-right text-sm font-semibold text-gray-800">
                                    {{ number_format($quantity, 4) }}
                                    {{ $item->unit->abbreviation ?? '' }}
                                </td>

                                <td class="px-5 py-4 text-right text-sm text-gray-600">
                                    {{ number_format($minimumStock, 4) }}
                                    {{ $item->unit->abbreviation ?? '' }}
                                </td>

                                <td class="px-5 py-4 text-center">
                                    @if($outOfStock)
                                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                            Out of Stock
                                        </span>
                                    @else
                                        <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700">
                                            Low Stock
                                        </span>
                                    @endif
                                </td>

                            </tr>

                        @endforeach

                    @empty

                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-gray-500">
                                No low-stock alerts found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

        <div class="border-t border-gray-200 px-5 py-4">
            {{ $alerts->links() }}
        </div>

    </div>

</div>
@endsection
