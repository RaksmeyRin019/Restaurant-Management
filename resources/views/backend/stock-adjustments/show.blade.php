
@extends('layouts.backend.app')

@section('title', 'Stock Adjustment Details')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Stock Adjustment Details
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Adjustment: {{ $adjustment->adjustment_number }}
            </p>
        </div>

        <a href="{{ route('admin.stock-adjustments.index') }}"
           class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
            Back to Adjustments
        </a>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Adjustment Summary --}}
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Adjustment Number</p>
            <p class="mt-2 text-lg font-bold text-slate-800">
                {{ $adjustment->adjustment_number }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Warehouse</p>
            <p class="mt-2 text-lg font-bold text-slate-800">
                {{ $adjustment->warehouse->name }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                {{ $adjustment->warehouse->branch->name }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Items</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">
                {{ $adjustment->items->count() }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Status</p>

            <div class="mt-2">
                @if($adjustment->status === 'approved')
                    <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-sm font-semibold text-emerald-700">
                        Approved
                    </span>
                @else
                    <span class="rounded-full bg-amber-100 px-3 py-1.5 text-sm font-semibold text-amber-700">
                        Draft
                    </span>
                @endif
            </div>
        </div>

    </div>

    {{-- Adjustment Information --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

        <h2 class="mb-5 text-lg font-bold text-slate-800">
            Adjustment Information
        </h2>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Reason
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $adjustment->reason ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Created By
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $adjustment->creator?->name ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Approved By
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $adjustment->approver?->name ?? 'Not approved' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Created At
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $adjustment->created_at?->format('d M Y H:i') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Adjusted At
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $adjustment->adjusted_at?->format('d M Y H:i') ?? 'Not adjusted' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Last Updated
                </p>
                <p class="mt-1 text-sm font-semibold text-slate-700">
                    {{ $adjustment->updated_at?->format('d M Y H:i') ?? '—' }}
                </p>
            </div>

        </div>

        @if($adjustment->notes)
            <div class="mt-6 border-t border-slate-100 pt-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Notes
                </p>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                    {{ $adjustment->notes }}
                </p>
            </div>
        @endif

    </div>

    {{-- Inventory Items --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-6 py-5">
            <h2 class="text-lg font-bold text-slate-800">
                Inventory Adjustment Items
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Comparison between recorded stock and physical count.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">

                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Inventory Item
                        </th>

                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                            System Qty
                        </th>

                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Counted Qty
                        </th>

                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Difference
                        </th>

                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Unit Cost
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Notes
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($adjustment->items as $item)
                        <tr class="hover:bg-slate-50">

                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ $item->inventoryItem->name }}
                                </p>

                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $item->inventoryItem->unit?->abbreviation ?? '' }}
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-slate-600">
                                {{ number_format((float) $item->system_quantity, 4) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-semibold text-slate-700">
                                {{ number_format((float) $item->counted_quantity, 4) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                @if((float) $item->difference_quantity > 0)
                                    <span class="font-semibold text-emerald-600">
                                        +{{ number_format((float) $item->difference_quantity, 4) }}
                                    </span>
                                @elseif((float) $item->difference_quantity < 0)
                                    <span class="font-semibold text-red-600">
                                        {{ number_format((float) $item->difference_quantity, 4) }}
                                    </span>
                                @else
                                    <span class="font-semibold text-slate-500">
                                        0.0000
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-slate-600">
                                {{ number_format((float) $item->unit_cost, 4) }}
                            </td>

                            <td class="px-6 py-4 text-sm text-slate-500">
                                {{ $item->notes ?: '—' }}
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">
                                No adjustment items found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

    </div>

    {{-- Actions --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">

        @if($adjustment->status === 'draft')

            @can('update', $adjustment)
                <a href="{{ route('admin.stock-adjustments.edit', $adjustment->id) }}"
                   class="rounded-xl border border-slate-300 px-6 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Edit Adjustment
                </a>
            @endcan

            @can('delete', $adjustment)
                <form method="POST"
                      action="{{ route('admin.stock-adjustments.destroy', $adjustment->id) }}"
                      onsubmit="return confirm('Are you sure you want to delete this stock adjustment?');">
                    @csrf
                    @method('DELETE')

                    <button type="submit"
                            class="w-full rounded-xl border border-red-200 px-6 py-3 text-sm font-semibold text-red-600 hover:bg-red-50">
                        Delete Draft
                    </button>
                </form>
            @endcan

            @can('approve', $adjustment)
                <form method="POST"
                      action="{{ route('admin.stock-adjustments.approve', $adjustment->id) }}"
                      onsubmit="return confirm('Approve this adjustment and apply stock changes?');">
                    @csrf

                    <button type="submit"
                            class="w-full rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                        Approve Adjustment
                    </button>
                </form>
            @endcan

        @endif

    </div>

</div>
@endsection
