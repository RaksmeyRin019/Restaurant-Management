@extends('layouts.backend.app')

@section('title', 'Purchase Receipt Details')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Purchase Receipt Details
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Receipt: {{ $receipt->receipt_number }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            <a href="{{ route('admin.purchase-receipts.index') }}"
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                Back to List
            </a>

            @can('update', $receipt)
                @if($receipt->status === 'draft')
                    <a href="{{ route('admin.purchase-receipts.edit', $receipt->id) }}"
                       class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                        Edit Receipt
                    </a>
                @endif
            @endcan

            @can('complete', $receipt)
                @if($receipt->status === 'draft')
                    <form method="POST"
                          action="{{ route('admin.purchase-receipts.complete', $receipt->id) }}"
                          onsubmit="return confirm('Complete this receipt? Accepted quantities will be added to inventory.')">
                        @csrf

                        <button type="submit"
                                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                            Complete Receipt
                        </button>
                    </form>
                @endif
            @endcan

            @can('delete', $receipt)
                @if($receipt->status === 'draft')
                    <form method="POST"
                          action="{{ route('admin.purchase-receipts.destroy', $receipt->id) }}"
                          onsubmit="return confirm('Are you sure you want to delete this draft receipt?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit"
                                class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                            Delete
                        </button>
                    </form>
                @endif
            @endcan

        </div>
    </div>

    {{-- Receipt Status --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

            <div>
                <p class="text-sm text-gray-500">Receipt Number</p>
                <h2 class="text-xl font-bold text-gray-800 mt-1">
                    {{ $receipt->receipt_number }}
                </h2>
            </div>

            @php
                $statusClasses = match ($receipt->status) {
                    'completed' => 'bg-green-100 text-green-700',
                    'draft' => 'bg-yellow-100 text-yellow-700',
                    default => 'bg-gray-100 text-gray-700',
                };
            @endphp

            <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-semibold {{ $statusClasses }}">
                {{ ucfirst(str_replace('_', ' ', $receipt->status)) }}
            </span>

        </div>
    </div>

    {{-- Summary Cards --}}
    @php
        $totalReceived = $receipt->items->sum('received_quantity');
        $totalAccepted = $receipt->items->sum('accepted_quantity');
        $totalRejected = $receipt->items->sum('rejected_quantity');
        $totalAcceptedValue = $receipt->items->sum(
            fn ($item) => (float) $item->accepted_quantity * (float) $item->unit_cost
        );
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Total Received</p>
            <p class="text-2xl font-bold text-gray-800 mt-2">
                {{ number_format((float) $totalReceived, 4) }}
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Accepted Quantity</p>
            <p class="text-2xl font-bold text-green-600 mt-2">
                {{ number_format((float) $totalAccepted, 4) }}
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Rejected Quantity</p>
            <p class="text-2xl font-bold text-red-600 mt-2">
                {{ number_format((float) $totalRejected, 4) }}
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Accepted Value</p>
            <p class="text-2xl font-bold text-indigo-600 mt-2">
                {{ number_format((float) $totalAcceptedValue, 4) }}
            </p>
        </div>

    </div>

    {{-- Purchase and Supplier Information --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-5">
                Purchase Information
            </h2>

            <div class="space-y-4">

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Purchase Number</span>

                    <a href="{{ route('admin.purchases.show', $receipt->purchase_id) }}"
                       class="text-sm font-semibold text-indigo-600 hover:underline">
                        {{ $receipt->purchase?->purchase_number ?? '-' }}
                    </a>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Purchase Date</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $receipt->purchase?->purchase_date?->format('d M Y') ?? '-' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Supplier</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $receipt->purchase?->supplier?->name ?? '-' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Branch</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $receipt->purchase?->branch?->name ?? '-' }}
                    </span>
                </div>

            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-5">
                Receiving Information
            </h2>

            <div class="space-y-4">

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Received Date</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $receipt->received_date?->format('d M Y') ?? '-' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Warehouse</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $receipt->warehouse?->name ?? '-' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Supplier Delivery Note</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $receipt->supplier_delivery_note ?: '-' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Received By</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $receipt->receiver?->name ?? '-' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Completed At</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $receipt->completed_at?->format('d M Y H:i') ?? '-' }}
                    </span>
                </div>

            </div>
        </div>

    </div>

    {{-- Receipt Items --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-800">
                Received Items
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Accepted quantities are added to inventory. Rejected quantities are recorded but not stocked.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Item
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Ordered
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Previously Received
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Current Received
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Accepted
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Rejected
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Unit Cost
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Rejection Reason
                        </th>
                    </tr>
                </thead>

                <tbody class="bg-white divide-y divide-gray-200">

                    @forelse($receipt->items as $item)

                        <tr class="hover:bg-gray-50">

                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-gray-800">
                                    {{ $item->purchaseItem?->item_name ?? $item->inventoryItem?->name ?? '-' }}
                                </p>

                                <p class="text-xs text-gray-500 mt-1">
                                    SKU: {{ $item->purchaseItem?->item_sku ?? '-' }}
                                </p>

                                <p class="text-xs text-gray-500">
                                    Unit: {{ $item->inventoryItem?->unit?->abbreviation ?? '-' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700">
                                {{ number_format((float) ($item->purchaseItem?->ordered_quantity ?? 0), 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700">
                                {{ number_format(
                                    max(
                                        0,
                                        (float) ($item->purchaseItem?->received_quantity ?? 0)
                                        - (float) $item->received_quantity
                                    ),
                                    4
                                ) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-semibold text-gray-800">
                                {{ number_format((float) $item->received_quantity, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-semibold text-green-600">
                                {{ number_format((float) $item->accepted_quantity, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-semibold text-red-600">
                                {{ number_format((float) $item->rejected_quantity, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700">
                                {{ number_format((float) $item->unit_cost, 4) }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ $item->rejection_reason ?: '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8"
                                class="px-5 py-10 text-center text-gray-500">
                                No receipt items found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

                @if($receipt->items->isNotEmpty())
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-5 py-4 text-sm font-semibold text-gray-800">
                                Total
                            </td>

                            <td></td>
                            <td></td>

                            <td class="px-5 py-4 text-right text-sm font-bold text-gray-800">
                                {{ number_format((float) $totalReceived, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-bold text-green-600">
                                {{ number_format((float) $totalAccepted, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-bold text-red-600">
                                {{ number_format((float) $totalRejected, 4) }}
                            </td>

                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif

            </table>
        </div>
    </div>

    {{-- Notes --}}
    @if($receipt->notes)
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-3">
                Receipt Notes
            </h2>

            <p class="text-sm text-gray-700 whitespace-pre-line">
                {{ $receipt->notes }}
            </p>
        </div>
    @endif

    {{-- Audit Information --}}
    <div class="bg-gray-50 border border-gray-200 rounded-xl p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">

            <div>
                <span class="text-gray-500">Created At:</span>
                <span class="font-medium text-gray-800">
                    {{ $receipt->created_at?->format('d M Y H:i') ?? '-' }}
                </span>
            </div>

            <div>
                <span class="text-gray-500">Last Updated:</span>
                <span class="font-medium text-gray-800">
                    {{ $receipt->updated_at?->format('d M Y H:i') ?? '-' }}
                </span>
            </div>

        </div>
    </div>

</div>
@endsection
