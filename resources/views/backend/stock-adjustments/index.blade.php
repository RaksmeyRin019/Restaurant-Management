@extends('layouts.backend.app')

@section('title', 'Stock Adjustments')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Stock Adjustments
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage inventory stock counts and adjustments.
            </p>
        </div>

        @can('create', App\Models\StockAdjustment::class)
            <a href="{{ route('admin.stock-adjustments.create') }}"
               class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                + Create Adjustment
            </a>
        @endcan
    </div>

    {{-- Flash Message --}}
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

    {{-- Filters --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('admin.stock-adjustments.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Search
                </label>
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Adjustment number..."
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                >
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Warehouse
                </label>
                <select
                    name="warehouse_id"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                >
                    <option value="">All Warehouses</option>
                    @foreach($warehouses as $warehouse)
                        <option
                            value="{{ $warehouse->id }}"
                            @selected(($filters['warehouse_id'] ?? '') == $warehouse->id)
                        >
                            {{ $warehouse->name }} - {{ $warehouse->branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Status
                </label>
                <select
                    name="status"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                >
                    <option value="">All Statuses</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>
                        Draft
                    </option>
                    <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>
                        Approved
                    </option>
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Date From
                </label>
                <input
                    type="date"
                    name="date_from"
                    value="{{ $filters['date_from'] ?? '' }}"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                >
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Date To
                </label>
                <input
                    type="date"
                    name="date_to"
                    value="{{ $filters['date_to'] ?? '' }}"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                >
            </div>

            <div class="flex flex-wrap items-center gap-2 md:col-span-2 xl:col-span-5">
                <button
                    type="submit"
                    class="rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-900"
                >
                    Apply Filters
                </button>

                <a
                    href="{{ route('admin.stock-adjustments.index') }}"
                    class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Adjustment
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Warehouse / Branch
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Reason
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Items
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Status
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Adjusted At
                        </th>
                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Action
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($adjustments as $adjustment)
                        <tr class="transition hover:bg-slate-50">
                            <td class="whitespace-nowrap px-6 py-4">
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ $adjustment->adjustment_number }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    #{{ $adjustment->id }}
                                </p>
                            </td>

                            <td class="px-6 py-4">
                                <p class="text-sm font-medium text-slate-700">
                                    {{ $adjustment->warehouse->name }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $adjustment->warehouse->branch->name }}
                                </p>
                            </td>

                            <td class="px-6 py-4 text-sm text-slate-600">
                                {{ $adjustment->reason ?: '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                {{ $adjustment->items->count() }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                @if($adjustment->status === 'approved')
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                        Approved
                                    </span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                                        Draft
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-500">
                                {{ $adjustment->adjusted_at?->format('d M Y H:i') ?? $adjustment->created_at?->format('d M Y H:i') }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <a
                                    href="{{ route('admin.stock-adjustments.show', $adjustment->id) }}"
                                    class="font-semibold text-emerald-600 transition hover:text-emerald-700"
                                >
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-500">
                                    No stock adjustments found.
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Create a stock adjustment to get started.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($adjustments->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">
                {{ $adjustments->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
