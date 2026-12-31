
@extends('layouts.backend.app')

@section('title', 'Inventory Transactions')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Inventory Transactions
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                View stock movement history across your warehouses.
            </p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <form method="GET"
              action="{{ route('admin.inventory-transactions.index') }}"
              class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">

            {{-- Search --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Search
                </label>
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Search item, warehouse, notes..."
                    class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                >
            </div>

            {{-- Warehouse --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Warehouse ID
                </label>
                <input
                    type="number"
                    name="warehouse_id"
                    min="1"
                    value="{{ $filters['warehouse_id'] ?? '' }}"
                    placeholder="Enter warehouse ID"
                    class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                >
            </div>

            {{-- Inventory Item --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Inventory Item ID
                </label>
                <input
                    type="number"
                    name="inventory_item_id"
                    min="1"
                    value="{{ $filters['inventory_item_id'] ?? '' }}"
                    placeholder="Enter inventory item ID"
                    class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                >
            </div>

            {{-- Transaction Type --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Transaction Type
                </label>
                <select
                    name="transaction_type"
                    class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">All Types</option>
                    <option value="stock_in" @selected(($filters['transaction_type'] ?? '') === 'stock_in')>
                        Stock In
                    </option>
                    <option value="stock_out" @selected(($filters['transaction_type'] ?? '') === 'stock_out')>
                        Stock Out
                    </option>
                </select>
            </div>

            {{-- From Date --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    From Date
                </label>
                <input
                    type="date"
                    name="date_from"
                    value="{{ $filters['date_from'] ?? '' }}"
                    class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                >
            </div>

            {{-- To Date --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    To Date
                </label>
                <input
                    type="date"
                    name="date_to"
                    value="{{ $filters['date_to'] ?? '' }}"
                    class="w-full rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500"
                >
            </div>

            {{-- Buttons --}}
            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition"
                >
                    Filter
                </button>

                <a
                    href="{{ route('admin.inventory-transactions.index') }}"
                    class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition"
                >
                    Reset
                </a>
            </div>

        </form>
    </div>

    {{-- Transaction Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

        <div class="px-5 py-4 border-b border-gray-200">
            <h2 class="font-semibold text-gray-800">
                Transaction History
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Warehouse</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Inventory Item</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Type</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Quantity</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Unit Cost</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Created By</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Action</th>
                    </tr>
                </thead>

                <tbody class="bg-white divide-y divide-gray-100">

                    @forelse($transactions as $transaction)
                        <tr class="hover:bg-gray-50 transition">

                            <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $transaction->created_at?->format('d M Y H:i') ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-700">
                                <div class="font-medium">
                                    {{ $transaction->warehouse?->name ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $transaction->warehouse?->branch?->name ?? '-' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-700">
                                <div class="font-medium">
                                    {{ $transaction->inventoryItem?->name ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $transaction->inventoryItem?->unit?->abbreviation ?? '' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                @if($transaction->transaction_type === 'stock_in')
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700">
                                        Stock In
                                    </span>
                                @elseif($transaction->transaction_type === 'stock_out')
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                                        Stock Out
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">
                                        {{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-sm text-right font-semibold {{ (float) $transaction->quantity >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ number_format((float) $transaction->quantity, 4) }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-sm text-right text-gray-700">
                                {{ number_format((float) $transaction->unit_cost, 4) }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $transaction->creator?->name ?? 'System' }}
                            </td>

                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <a
                                    href="{{ route('admin.inventory-transactions.show', $transaction->id) }}"
                                    class="text-emerald-600 hover:text-emerald-800 font-medium text-sm"
                                >
                                    View
                                </a>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-gray-500">
                                No inventory transactions found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-5 py-4 border-t border-gray-200">
            {{ $transactions->withQueryString()->links() }}
        </div>

    </div>
</div>
@endsection
