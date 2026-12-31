
@extends('layouts.backend.app')

@section('title', 'Purchase Receipt Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Purchase Receipt Management</h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage supplier deliveries and received inventory.
            </p>
        </div>

        @can('purchase_receipts.create')
            <a href="{{ route('admin.purchase-receipts.create') }}"
               class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                + Create Receipt
            </a>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <form method="GET"
              action="{{ route('admin.purchase-receipts.index') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Search
                </label>
                <input type="text"
                       name="search"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Receipt or purchase number"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Purchase ID
                </label>
                <input type="number"
                       name="purchase_id"
                       value="{{ $filters['purchase_id'] ?? '' }}"
                       min="1"
                       placeholder="Purchase ID"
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
                    @foreach(['draft', 'completed'] as $status)
                        <option value="{{ $status }}"
                            @selected(($filters['status'] ?? '') === $status)>
                            {{ ucfirst($status) }}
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

                <a href="{{ route('admin.purchase-receipts.index') }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Receipt Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Receipt Number
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Purchase
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Branch / Warehouse
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Received Date
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Received By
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
                    @forelse($receipts as $receipt)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-800">
                                    {{ $receipt->receipt_number }}
                                </span>

                                @if($receipt->supplier_delivery_note)
                                    <div class="text-xs text-gray-500 mt-1">
                                        Delivery Note:
                                        {{ $receipt->supplier_delivery_note }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('admin.purchases.show', $receipt->purchase_id) }}"
                                   class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                                    {{ $receipt->purchase?->purchase_number ?? '-' }}
                                </a>

                                <div class="text-xs text-gray-500 mt-1">
                                    {{ $receipt->purchase?->supplier?->name ?? '-' }}
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-800">
                                    {{ $receipt->purchase?->branch?->name ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $receipt->warehouse?->name ?? '-' }}
                                </div>
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-700 whitespace-nowrap">
                                {{ $receipt->received_date?->format('d M Y') ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-700">
                                {{ $receipt->receiver?->name ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @php
                                    $statusClasses = match($receipt->status) {
                                        'draft' => 'bg-gray-100 text-gray-700',
                                        'completed' => 'bg-green-100 text-green-700',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp

                                <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full {{ $statusClasses }}">
                                    {{ ucfirst($receipt->status) }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-3">

                                    @can('view', $receipt)
                                        <a href="{{ route('admin.purchase-receipts.show', $receipt->id) }}"
                                           class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $receipt)
                                        <a href="{{ route('admin.purchase-receipts.edit', $receipt->id) }}"
                                           class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('complete', $receipt)
                                        @if($receipt->status === 'draft')
                                            <form method="POST"
                                                  action="{{ route('admin.purchase-receipts.complete', $receipt->id) }}"
                                                  onsubmit="return confirm('Complete this receipt and add accepted quantities to inventory?')">
                                                @csrf

                                                <button type="submit"
                                                        class="text-green-600 hover:text-green-800 text-sm font-medium">
                                                    Complete
                                                </button>
                                            </form>
                                        @endif
                                    @endcan

                                    @can('delete', $receipt)
                                        <form method="POST"
                                              action="{{ route('admin.purchase-receipts.destroy', $receipt->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this draft receipt?')">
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
                                    No purchase receipts found.
                                </p>
                                <p class="text-sm text-gray-400 mt-1">
                                    Create a receipt when a supplier delivery arrives.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $receipts->links() }}
        </div>
    </div>

</div>
@endsection
