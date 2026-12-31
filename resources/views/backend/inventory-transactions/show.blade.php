
@extends('layouts.backend.app')

@section('title', 'Inventory Transaction Details')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Inventory Transaction Details
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                View complete stock movement information.
            </p>
        </div>

        <a
            href="{{ route('admin.inventory-transactions.index') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition"
        >
            Back to Transactions
        </a>
    </div>

    {{-- Transaction Summary --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        {{-- Transaction Type --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <p class="text-sm text-gray-500">Transaction Type</p>

            @if($transaction->transaction_type === 'stock_in')
                <span class="inline-flex mt-3 px-3 py-1.5 text-sm font-semibold rounded-full bg-emerald-100 text-emerald-700">
                    Stock In
                </span>
            @elseif($transaction->transaction_type === 'stock_out')
                <span class="inline-flex mt-3 px-3 py-1.5 text-sm font-semibold rounded-full bg-red-100 text-red-700">
                    Stock Out
                </span>
            @else
                <span class="inline-flex mt-3 px-3 py-1.5 text-sm font-semibold rounded-full bg-gray-100 text-gray-700">
                    {{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}
                </span>
            @endif
        </div>

        {{-- Transaction Quantity --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <p class="text-sm text-gray-500">Transaction Quantity</p>

            <p class="text-2xl font-bold mt-2 {{ (float) $transaction->quantity >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                {{ number_format((float) $transaction->quantity, 4) }}

                <span class="text-sm font-normal text-gray-500">
                    {{ $transaction->inventoryItem?->unit?->abbreviation ?? '' }}
                </span>
            </p>
        </div>

        {{-- Unit Cost --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <p class="text-sm text-gray-500">Unit Cost</p>

            <p class="text-2xl font-bold text-gray-800 mt-2">
                {{ number_format((float) $transaction->unit_cost, 4) }}
            </p>
        </div>

    </div>

    {{-- Transaction Information --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="font-semibold text-gray-800">
                Transaction Information
            </h2>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">

            {{-- Transaction ID --}}
            <div>
                <p class="text-sm text-gray-500">Transaction ID</p>
                <p class="font-semibold text-gray-800 mt-1">
                    #{{ $transaction->id }}
                </p>
            </div>

            {{-- Transaction Date --}}
            <div>
                <p class="text-sm text-gray-500">Transaction Date</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $transaction->created_at?->format('d M Y, H:i:s') ?? '-' }}
                </p>
            </div>

            {{-- Warehouse --}}
            <div>
                <p class="text-sm text-gray-500">Warehouse</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $transaction->warehouse?->name ?? '-' }}
                </p>
            </div>

            {{-- Branch --}}
            <div>
                <p class="text-sm text-gray-500">Branch</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $transaction->warehouse?->branch?->name ?? '-' }}
                </p>
            </div>

            {{-- Inventory Item --}}
            <div>
                <p class="text-sm text-gray-500">Inventory Item</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $transaction->inventoryItem?->name ?? '-' }}
                </p>
            </div>

            {{-- Item Source --}}
            <div>
                <p class="text-sm text-gray-500">Item Source</p>

                <p class="font-semibold text-gray-800 mt-1">
                    @if($transaction->inventoryItem?->ingredient)
                        Ingredient:
                        {{ $transaction->inventoryItem->ingredient->name }}

                    @elseif($transaction->inventoryItem?->productVariation)
                        Product:
                        {{ $transaction->inventoryItem->productVariation->product?->name ?? '-' }}

                        @if($transaction->inventoryItem->productVariation->name)
                            - {{ $transaction->inventoryItem->productVariation->name }}
                        @endif
                    @else
                        -
                    @endif
                </p>
            </div>

            {{-- Unit --}}
            <div>
                <p class="text-sm text-gray-500">Unit</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $transaction->inventoryItem?->unit?->name ?? '-' }}
                    ({{ $transaction->inventoryItem?->unit?->abbreviation ?? '-' }})
                </p>
            </div>

            {{-- Reference Type --}}
            <div>
                <p class="text-sm text-gray-500">Reference Type</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $transaction->reference_type
                        ? ucfirst(str_replace('_', ' ', $transaction->reference_type))
                        : '-' }}
                </p>
            </div>

            {{-- Reference ID --}}
            <div>
                <p class="text-sm text-gray-500">Reference ID</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $transaction->reference_id ?? '-' }}
                </p>
            </div>

            {{-- Created By --}}
            <div>
                <p class="text-sm text-gray-500">Created By</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $transaction->creator?->name ?? 'System' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Notes --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="font-semibold text-gray-800">
                Notes
            </h2>
        </div>

        <div class="p-6">
            <p class="text-sm text-gray-700 whitespace-pre-line">
                {{ $transaction->notes ?: 'No additional notes.' }}
            </p>
        </div>

    </div>

</div>
@endsection
