
@extends('layouts.backend.app')

@section('title', 'Stock Transfers')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Stock Transfers</h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage stock movements between warehouses.
            </p>
        </div>

        @can('create', App\Models\StockTransfer::class)
            <a href="{{ route('admin.stock-transfers.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                + Create Transfer
            </a>
        @endcan
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('admin.stock-transfers.index') }}"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Search</label>
                <input type="text" name="search"
                       value="{{ request('search') }}"
                       placeholder="Transfer number or warehouse"
                       class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                <select name="status"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All statuses</option>
                    @foreach (['draft', 'partially_shipped', 'in_transit', 'partially_received', 'completed'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>
                            {{ ucwords(str_replace('_', ' ', $status)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">From date</label>
                <input type="date" name="date_from"
                       value="{{ request('date_from') }}"
                       class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">To date</label>
                <input type="date" name="date_to"
                       value="{{ request('date_to') }}"
                       class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-4">
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Apply Filters
                </button>

                <a href="{{ route('admin.stock-transfers.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Transfer No.</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">From Warehouse</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">To Warehouse</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Items</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Created</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse ($transfers as $transfer)
                        @php
                            $statusClasses = match ($transfer->status) {
                                'draft' => 'bg-gray-100 text-gray-700',
                                'partially_shipped' => 'bg-yellow-100 text-yellow-800',
                                'in_transit' => 'bg-blue-100 text-blue-800',
                                'partially_received' => 'bg-orange-100 text-orange-800',
                                'completed' => 'bg-green-100 text-green-800',
                                default => 'bg-gray-100 text-gray-700',
                            };
                        @endphp

                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-6 py-4">
                                <a href="{{ route('admin.stock-transfers.show', $transfer) }}"
                                   class="font-semibold text-indigo-600 hover:text-indigo-800">
                                    {{ $transfer->transfer_number }}
                                </a>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                {{ $transfer->fromWarehouse?->name ?? '—' }}
                                <div class="text-xs text-gray-400">
                                    {{ $transfer->fromWarehouse?->branch?->name ?? '' }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                {{ $transfer->toWarehouse?->name ?? '—' }}
                                <div class="text-xs text-gray-400">
                                    {{ $transfer->toWarehouse?->branch?->name ?? '' }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                {{ $transfer->items->count() }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                                    {{ ucwords(str_replace('_', ' ', $transfer->status)) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                {{ $transfer->created_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <a href="{{ route('admin.stock-transfers.show', $transfer) }}"
                                   class="font-medium text-indigo-600 hover:text-indigo-800">
                                    View
                                </a>

                                @can('update', $transfer)
                                    <a href="{{ route('admin.stock-transfers.edit', $transfer) }}"
                                       class="ml-3 font-medium text-gray-600 hover:text-gray-900">
                                        Edit
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="font-medium text-gray-700">No stock transfers found.</p>
                                <p class="mt-1 text-sm text-gray-500">Create a transfer to move stock between warehouses.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transfers->hasPages())
            <div class="border-t border-gray-200 px-6 py-4">
                {{ $transfers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
