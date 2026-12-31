@extends('layouts.backend.app')

@section('title', 'Purchase Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Purchase Management</h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage purchase orders and supplier purchases.
            </p>
        </div>

        @can('purchases.create')
            <a href="{{ route('admin.purchases.create') }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                + Create Purchase
            </a>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <form method="GET" action="{{ route('admin.purchases.index') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Search
                </label>
                <input type="text"
                       name="search"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Purchase number or supplier"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Branch
                </label>
                <select name="branch_id"
                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected(($filters['branch_id'] ?? '') == $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Supplier ID
                </label>
                <input type="number"
                       name="supplier_id"
                       value="{{ $filters['supplier_id'] ?? '' }}"
                       min="1"
                       placeholder="Supplier ID"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Warehouse ID
                </label>
                <input type="number"
                       name="warehouse_id"
                       value="{{ $filters['warehouse_id'] ?? '' }}"
                       min="1"
                       placeholder="Warehouse ID"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Status
                </label>
                <select name="status"
                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All statuses</option>
                    @foreach([
                        'draft',
                        'submitted',
                        'approved',
                        'partially_received',
                        'received',
                        'cancelled'
                    ] as $status)
                        <option value="{{ $status }}"
                            @selected(($filters['status'] ?? '') === $status)>
                            {{ ucwords(str_replace('_', ' ', $status)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Date From
                </label>
                <input type="date"
                       name="date_from"
                       value="{{ $filters['date_from'] ?? '' }}"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Date To
                </label>
                <input type="date"
                       name="date_to"
                       value="{{ $filters['date_to'] ?? '' }}"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                    Filter
                </button>

                <a href="{{ route('admin.purchases.index') }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Purchase Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Purchase Number
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Branch / Warehouse
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Supplier
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Purchase Date
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Grand Total
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">
                            Status
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($purchases as $purchase)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-800">
                                    {{ $purchase->purchase_number }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-800">
                                    {{ $purchase->branch?->name ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $purchase->warehouse?->name ?? '-' }}
                                </div>
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-700">
                                {{ $purchase->supplier?->name ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-700 whitespace-nowrap">
                                {{ $purchase->purchase_date?->format('d M Y') ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="font-semibold text-gray-800">
                                    {{ number_format((float) $purchase->grand_total, 2) }}
                                    {{ $purchase->currency }}
                                </div>
                            </td>

                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @php
                                    $statusClasses = match($purchase->status) {
                                        'draft' => 'bg-gray-100 text-gray-700',
                                        'submitted' => 'bg-blue-100 text-blue-700',
                                        'approved' => 'bg-indigo-100 text-indigo-700',
                                        'partially_received' => 'bg-yellow-100 text-yellow-700',
                                        'received' => 'bg-green-100 text-green-700',
                                        'cancelled' => 'bg-red-100 text-red-700',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp

                                <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full {{ $statusClasses }}">
                                    {{ ucwords(str_replace('_', ' ', $purchase->status)) }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-3">
                                    @can('view', $purchase)
                                        <a href="{{ route('admin.purchases.show', $purchase->id) }}"
                                           class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $purchase)
                                        <a href="{{ route('admin.purchases.edit', $purchase->id) }}"
                                           class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $purchase)
                                        <form method="POST"
                                              action="{{ route('admin.purchases.destroy', $purchase->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this purchase?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="text-red-600 hover:text-red-800 text-sm font-medium">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="text-gray-500 font-medium">
                                    No purchases found.
                                </p>
                                <p class="text-sm text-gray-400 mt-1">
                                    Create a purchase order to get started.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $purchases->links() }}
        </div>
    </div>

</div>
@endsection
