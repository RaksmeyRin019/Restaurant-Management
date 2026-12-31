
@extends('layouts.backend.app')

@section('title', 'Inventory Item Details')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.inventory-items.index') }}"
               class="text-sm font-medium text-slate-500 hover:text-emerald-600">
                ← Back to Inventory Items
            </a>

            <h1 class="mt-3 text-2xl font-bold text-slate-800">
                Inventory Item Details
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                View inventory item information and current stock records.
            </p>
        </div>

        @can('update', $item)
            <a href="{{ route('admin.inventory-items.edit', $item->id) }}"
               class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">
                Edit Inventory Item
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-semibold text-slate-800">
                General Information
            </h2>

            <div class="space-y-4">

                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">
                        Inventory Item ID
                    </p>
                    <p class="mt-1 font-semibold text-slate-800">
                        #{{ $item->id }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">
                        Item Name
                    </p>
                    <p class="mt-1 font-semibold text-slate-800">
                        {{ $item->name }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">
                        Item Type
                    </p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ ucfirst($item->item_type) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">
                        Unit
                    </p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $item->unit?->name ?? '-' }}
                        ({{ $item->unit?->abbreviation ?? '-' }})
                    </p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">
                        Status
                    </p>

                    @if($item->is_active)
                        <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                            Active
                        </span>
                    @else
                        <span class="mt-1 inline-flex rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                            Inactive
                        </span>
                    @endif
                </div>

                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">
                        Created At
                    </p>
                    <p class="mt-1 text-sm text-slate-700">
                        {{ $item->created_at?->format('d M Y, h:i A') ?? '-' }}
                    </p>
                </div>

            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-semibold text-slate-800">
                Source Information
            </h2>

            @if($item->ingredient)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-xs font-semibold uppercase text-amber-700">
                        Ingredient
                    </p>

                    <p class="mt-2 text-lg font-semibold text-slate-800">
                        {{ $item->ingredient->name }}
                    </p>

                    <p class="mt-1 text-sm text-slate-600">
                        SKU: {{ $item->ingredient->sku }}
                    </p>
                </div>

            @elseif($item->productVariation)
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                    <p class="text-xs font-semibold uppercase text-blue-700">
                        Product Variation
                    </p>

                    <p class="mt-2 text-lg font-semibold text-slate-800">
                        {{ $item->productVariation->name }}
                    </p>

                    <p class="mt-1 text-sm text-slate-600">
                        Product:
                        {{ $item->productVariation->product?->name ?? '-' }}
                    </p>

                    <p class="mt-1 text-sm text-slate-600">
                        SKU: {{ $item->productVariation->sku ?? '-' }}
                    </p>
                </div>

            @else
                <p class="text-sm text-slate-400">
                    Source information is unavailable.
                </p>
            @endif
        </div>

    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

        <div class="mb-5">
            <h2 class="text-lg font-semibold text-slate-800">
                Warehouse Stock
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Stock quantities recorded for this inventory item by warehouse.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">

                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">
                            Warehouse
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">
                            Quantity
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">
                            Unit
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($item->stocks as $stock)
                        <tr>
                            <td class="px-5 py-4 text-sm font-medium text-slate-800">
                                {{ $stock->warehouse?->name ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-slate-700">
                                {{ number_format((float) $stock->quantity, 4) }}
                            </td>

                            <td class="px-5 py-4 text-right text-sm text-slate-600">
                                {{ $item->unit?->abbreviation ?? '-' }}
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="3"
                                class="px-5 py-10 text-center text-sm text-slate-400">
                                No warehouse stock records found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>

            </table>
        </div>

    </div>

</div>
@endsection

