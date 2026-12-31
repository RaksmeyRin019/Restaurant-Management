@extends('layouts.backend.app')

@section('title', 'Purchase Details')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Purchase Details</h1>
            <p class="text-sm text-gray-500 mt-1">
                Purchase Number: {{ $purchase->purchase_number }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.purchases.index') }}"
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                Back
            </a>

            @can('update', $purchase)
                <a href="{{ route('admin.purchases.edit', $purchase->id) }}"
                   class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                    Edit Purchase
                </a>
            @endcan

            @can('delete', $purchase)
                <form method="POST"
                      action="{{ route('admin.purchases.destroy', $purchase->id) }}"
                      onsubmit="return confirm('Are you sure you want to delete this purchase?')">
                    @csrf
                    @method('DELETE')

                    <button type="submit"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        Delete
                    </button>
                </form>
            @endcan

            {{-- Submit Purchase --}}
            @can('submit', $purchase)
                @if($purchase->status === 'draft')
                    <form method="POST"
                        action="{{ route('admin.purchases.submit', $purchase->id) }}"
                        onsubmit="return confirm('Are you sure you want to submit this purchase?')">
                        @csrf

                        <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Submit Purchase
                        </button>
                    </form>
                @endif
            @endcan

            {{-- Approve Purchase --}}
            @can('approve', $purchase)
                @if($purchase->status === 'submitted')
                    <form method="POST"
                        action="{{ route('admin.purchases.approve', $purchase->id) }}"
                        onsubmit="return confirm('Are you sure you want to approve this purchase?')">
                        @csrf

                        <button type="submit"
                                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                            Approve Purchase
                        </button>
                    </form>
                @endif
            @endcan

            {{-- Return Purchase for Revision --}}
            @can('returnForRevision', $purchase)
                @if($purchase->status === 'submitted')
                    <form method="POST"
                        action="{{ route('admin.purchases.return-for-revision', $purchase->id) }}"
                        onsubmit="return confirm('Return this purchase to draft for revision?')">
                        @csrf

                        <button type="submit"
                                class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600">
                            Return for Revision
                        </button>
                    </form>
                @endif
            @endcan

            {{-- Cancel Purchase --}}
            @can('cancel', $purchase)
                @if(in_array($purchase->status, ['draft', 'submitted', 'approved'], true))
                    <form method="POST"
                        action="{{ route('admin.purchases.cancel', $purchase->id) }}"
                        onsubmit="return confirm('Are you sure you want to cancel this purchase? This action cannot be undone.')">
                        @csrf

                        <button type="submit"
                                class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                            Cancel Purchase
                        </button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    {{-- Status and Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-gray-500">Purchase Status</p>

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

            <span class="inline-flex mt-3 px-3 py-1 rounded-full text-sm font-semibold {{ $statusClasses }}">
                {{ ucwords(str_replace('_', ' ', $purchase->status)) }}
            </span>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-gray-500">Grand Total</p>
            <p class="text-xl font-bold text-indigo-600 mt-2">
                {{ number_format((float) $purchase->grand_total, 2) }}
                {{ $purchase->currency }}
            </p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-gray-500">Purchase Date</p>
            <p class="text-lg font-semibold text-gray-800 mt-2">
                {{ $purchase->purchase_date?->format('d M Y') ?? '-' }}
            </p>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <p class="text-sm text-gray-500">Expected Delivery</p>
            <p class="text-lg font-semibold text-gray-800 mt-2">
                {{ $purchase->expected_delivery_date?->format('d M Y') ?? '-' }}
            </p>
        </div>

    </div>

    {{-- Inventory Notice --}}
    <div class="flex items-start gap-3 bg-blue-50 border border-blue-200 rounded-xl p-4">
        <div class="text-blue-600 text-xl">ⓘ</div>
        <div>
            <p class="font-semibold text-blue-800">
                Inventory Receiving Notice
            </p>
            <p class="text-sm text-blue-700 mt-1">
                Creating a purchase order does not increase inventory stock.
                Stock will increase only when the actual goods are received
                and recorded through the purchase receiving process.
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
                    <span class="text-sm font-semibold text-gray-800">
                        {{ $purchase->purchase_number }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Branch</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $purchase->branch?->name ?? '-' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Warehouse</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $purchase->warehouse?->name ?? '-' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Currency</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $purchase->currency }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Exchange Rate</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ number_format((float) $purchase->exchange_rate, 6) }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-sm text-gray-500">Created By</span>
                    <span class="text-sm font-medium text-gray-800">
                        {{ $purchase->creator?->name ?? '-' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-5">
                Supplier Information
            </h2>

            <div class="space-y-4">
                <div>
                    <p class="text-sm text-gray-500">Supplier Name</p>
                    <p class="font-semibold text-gray-800 mt-1">
                        {{ $purchase->supplier?->name ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Supplier Code</p>
                    <p class="text-sm text-gray-800 mt-1">
                        {{ $purchase->supplier?->supplier_code ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Contact Person</p>
                    <p class="text-sm text-gray-800 mt-1">
                        {{ $purchase->supplier?->contact_person ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Phone</p>
                    <p class="text-sm text-gray-800 mt-1">
                        {{ $purchase->supplier?->phone ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Email</p>
                    <p class="text-sm text-gray-800 mt-1">
                        {{ $purchase->supplier?->email ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Address</p>
                    <p class="text-sm text-gray-800 mt-1">
                        {{ $purchase->supplier?->address ?? '-' }}
                    </p>
                </div>
            </div>
        </div>

    </div>

    {{-- Purchase Items --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-800">
                Purchase Items
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Ordered and received quantities for this purchase.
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
                            Received
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Unit Cost
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Discount
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Tax
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Line Total
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                    @forelse($purchase->items as $item)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-medium text-gray-800">
                                    {{ $item->item_name }}
                                </p>

                                <p class="text-xs text-gray-500 mt-1">
                                    SKU: {{ $item->item_sku ?? '-' }}
                                </p>

                                @if($item->notes)
                                    <p class="text-xs text-gray-500 mt-1">
                                        {{ $item->notes }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700">
                                {{ number_format((float) $item->ordered_quantity, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700">
                                {{ number_format((float) $item->received_quantity, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700 whitespace-nowrap">
                                {{ number_format((float) $item->unit_cost, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700 whitespace-nowrap">
                                {{ number_format((float) $item->discount_amount, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-gray-700 whitespace-nowrap">
                                {{ number_format((float) $item->tax_amount, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm font-semibold text-gray-800 whitespace-nowrap">
                                {{ number_format((float) $item->line_total, 4) }}
                                {{ $purchase->currency }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                No purchase items found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

    {{-- Financial Summary --}}
    <div class="flex justify-end">
        <div class="w-full max-w-md bg-white rounded-xl shadow-sm border border-gray-200 p-6">

            <h2 class="text-lg font-semibold text-gray-800 mb-5">
                Financial Summary
            </h2>

            <div class="space-y-3 text-sm">

                <div class="flex justify-between">
                    <span class="text-gray-500">Subtotal</span>
                    <span class="font-medium text-gray-800">
                        {{ number_format((float) $purchase->subtotal, 4) }}
                    </span>
                </div>

                <div class="flex justify-between">
                    <span class="text-gray-500">Discount</span>
                    <span class="font-medium text-gray-800">
                        - {{ number_format((float) $purchase->discount_amount, 4) }}
                    </span>
                </div>

                <div class="flex justify-between">
                    <span class="text-gray-500">Tax</span>
                    <span class="font-medium text-gray-800">
                        {{ number_format((float) $purchase->tax_amount, 4) }}
                    </span>
                </div>

                <div class="flex justify-between">
                    <span class="text-gray-500">Shipping</span>
                    <span class="font-medium text-gray-800">
                        {{ number_format((float) $purchase->shipping_amount, 4) }}
                    </span>
                </div>

                <div class="border-t border-gray-200 pt-4 flex justify-between">
                    <span class="text-base font-bold text-gray-800">
                        Grand Total
                    </span>

                    <span class="text-lg font-bold text-indigo-600">
                        {{ number_format((float) $purchase->grand_total, 4) }}
                        {{ $purchase->currency }}
                    </span>
                </div>

            </div>
        </div>
    </div>

    {{-- Notes --}}
    @if($purchase->notes)
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-3">
                Purchase Notes
            </h2>

            <p class="text-sm text-gray-700 whitespace-pre-line">
                {{ $purchase->notes }}
            </p>
        </div>
    @endif

    {{-- Timestamps --}}
    <div class="text-xs text-gray-400 flex flex-wrap justify-between gap-2">
        <span>
            Created: {{ $purchase->created_at?->format('d M Y H:i') ?? '-' }}
        </span>
        <span>
            Last Updated: {{ $purchase->updated_at?->format('d M Y H:i') ?? '-' }}
        </span>
    </div>

</div>
@endsection
