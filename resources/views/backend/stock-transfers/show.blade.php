
@extends('layouts.backend.app')

@section('title', 'Stock Transfer Details')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.stock-transfers.index') }}"
               class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                ← Back to Stock Transfers
            </a>

            <h1 class="mt-3 text-2xl font-bold text-gray-900">
                {{ $transfer->transfer_number }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Created {{ $transfer->created_at?->format('d M Y, h:i A') ?? '—' }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('update', $transfer)
                <a href="{{ route('admin.stock-transfers.edit', $transfer) }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Edit
                </a>
            @endcan

            @can('delete', $transfer)
                <form method="POST"
                      action="{{ route('admin.stock-transfers.destroy', $transfer) }}"
                      onsubmit="return confirm('Delete this draft transfer?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">
                        Delete
                    </button>
                </form>
            @endcan
        </div>
    </div>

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

    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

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

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-gray-900">Transfer Status</h2>
            <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $statusClasses }}">
                {{ ucwords(str_replace('_', ' ', $transfer->status)) }}
            </span>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            <div class="rounded-lg bg-gray-50 p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">From Warehouse</p>
                <h3 class="mt-2 text-lg font-semibold text-gray-900">
                    {{ $transfer->fromWarehouse?->name ?? '—' }}
                </h3>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $transfer->fromWarehouse?->branch?->name ?? '—' }}
                </p>
            </div>

            <div class="rounded-lg bg-gray-50 p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">To Warehouse</p>
                <h3 class="mt-2 text-lg font-semibold text-gray-900">
                    {{ $transfer->toWarehouse?->name ?? '—' }}
                </h3>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $transfer->toWarehouse?->branch?->name ?? '—' }}
                </p>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <p class="text-xs text-gray-500">Created By</p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ $transfer->creator?->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Shipped By</p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ $transfer->shipper?->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Received By</p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ $transfer->receiver?->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Shipped At</p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ $transfer->shipped_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Completed At</p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ $transfer->completed_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>
        </div>

        @if ($transfer->notes)
            <div class="mt-6 border-t border-gray-100 pt-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Notes</p>
                <p class="mt-2 text-sm text-gray-700">{{ $transfer->notes }}</p>
            </div>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-lg font-semibold text-gray-900">Transfer Items</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Item</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Requested</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Shipped</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Received</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Pending Dispatch</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Pending Receive</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @foreach ($transfer->items as $item)
                        @php
                            $requested = (float) $item->requested_quantity;
                            $shipped = (float) $item->shipped_quantity;
                            $received = (float) $item->received_quantity;
                            $pendingDispatch = max(0, $requested - $shipped);
                            $pendingReceive = max(0, $shipped - $received);
                            $unit = $item->inventoryItem?->unit?->abbreviation ?? '';
                        @endphp

                        <tr>
                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ $item->inventoryItem?->name ?? 'Unknown item' }}
                                </p>
                                <p class="text-xs text-gray-500">{{ $unit }}</p>
                                @if ($item->notes)
                                    <p class="mt-1 text-xs text-gray-400">{{ $item->notes }}</p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-700">
                                {{ number_format($requested, 4) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-700">
                                {{ number_format($shipped, 4) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-700">
                                {{ number_format($received, 4) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm {{ $pendingDispatch > 0 ? 'font-semibold text-orange-600' : 'text-gray-500' }}">
                                {{ number_format($pendingDispatch, 4) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm {{ $pendingReceive > 0 ? 'font-semibold text-blue-600' : 'text-gray-500' }}">
                                {{ number_format($pendingReceive, 4) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if (in_array($transfer->status, ['draft', 'partially_shipped', 'in_transit', 'partially_received'], true))
        @can('dispatch', $transfer)
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Dispatch Stock</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Enter quantities to dispatch from the source warehouse. You can dispatch remaining quantities later.
                </p>

                <form method="POST"
                      action="{{ route('admin.stock-transfers.dispatch', $transfer) }}"
                      class="mt-5 space-y-4">
                    @csrf

                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-b border-gray-200 text-left text-xs font-semibold uppercase text-gray-500">
                                    <th class="pb-3 pr-4">Item</th>
                                    <th class="pb-3 pr-4 text-right">Remaining</th>
                                    <th class="w-48 pb-3 text-right">Dispatch Quantity</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($transfer->items as $item)
                                    @php
                                        $remaining = max(
                                            0,
                                            (float) $item->requested_quantity - (float) $item->shipped_quantity
                                        );
                                    @endphp

                                    @if ($remaining > 0)
                                        <tr class="border-b border-gray-100">
                                            <td class="py-3 pr-4 text-sm font-medium text-gray-800">
                                                {{ $item->inventoryItem?->name }}
                                            </td>

                                            <td class="py-3 pr-4 text-right text-sm text-gray-600">
                                                {{ number_format($remaining, 4) }}
                                            </td>

                                            <td class="py-3 text-right">
                                                <input type="hidden"
                                                       name="items[{{ $loop->index }}][transfer_item_id]"
                                                       value="{{ $item->id }}">

                                                <input type="number"
                                                       name="items[{{ $loop->index }}][quantity]"
                                                       min="0.0001"
                                                       max="{{ $remaining }}"
                                                       step="0.0001"
                                                       class="w-full rounded-lg border-gray-300 text-right text-sm shadow-sm"
                                                       placeholder="0.0000">
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
                                onclick="return confirm('Dispatch the entered stock quantities?')">
                            Dispatch Stock
                        </button>
                    </div>
                </form>
            </div>
        @endcan
    @endif

    @if (in_array($transfer->status, ['partially_shipped', 'in_transit', 'partially_received'], true))
        @can('receive', $transfer)
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Receive Stock</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Enter quantities physically accepted at the destination warehouse. You can receive remaining quantities later.
                </p>

                <form method="POST"
                      action="{{ route('admin.stock-transfers.receive', $transfer) }}"
                      class="mt-5 space-y-4">
                    @csrf

                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-b border-gray-200 text-left text-xs font-semibold uppercase text-gray-500">
                                    <th class="pb-3 pr-4">Item</th>
                                    <th class="pb-3 pr-4 text-right">Pending Receive</th>
                                    <th class="w-48 pb-3 text-right">Received Quantity</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($transfer->items as $item)
                                    @php
                                        $pending = max(
                                            0,
                                            (float) $item->shipped_quantity - (float) $item->received_quantity
                                        );
                                    @endphp

                                    @if ($pending > 0)
                                        <tr class="border-b border-gray-100">
                                            <td class="py-3 pr-4 text-sm font-medium text-gray-800">
                                                {{ $item->inventoryItem?->name }}
                                            </td>

                                            <td class="py-3 pr-4 text-right text-sm text-gray-600">
                                                {{ number_format($pending, 4) }}
                                            </td>

                                            <td class="py-3 text-right">
                                                <input type="hidden"
                                                       name="items[{{ $loop->index }}][transfer_item_id]"
                                                       value="{{ $item->id }}">

                                                <input type="number"
                                                       name="items[{{ $loop->index }}][quantity]"
                                                       min="0.0001"
                                                       max="{{ $pending }}"
                                                       step="0.0001"
                                                       class="w-full rounded-lg border-gray-300 text-right text-sm shadow-sm"
                                                       placeholder="0.0000">
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-700"
                                onclick="return confirm('Receive the entered stock quantities?')">
                            Receive Stock
                        </button>
                    </div>
                </form>
            </div>
        @endcan
    @endif

</div>
@endsection
