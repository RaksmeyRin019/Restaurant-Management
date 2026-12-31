
@extends('layouts.backend.app')

@section('title', 'Kitchen Item Details')

@section('content')
@php
    $orderItem = $kitchenItem->orderItem;
    $order = $orderItem?->order;

    $statusStyles = [
        'pending' => 'bg-yellow-100 text-yellow-800',
        'preparing' => 'bg-blue-100 text-blue-800',
        'ready' => 'bg-green-100 text-green-800',
        'served' => 'bg-gray-100 text-gray-700',
    ];

    $statusClass = $statusStyles[$kitchenItem->status]
        ?? 'bg-gray-100 text-gray-700';

    $nextStatus = [
        'pending' => 'preparing',
        'preparing' => 'ready',
        'ready' => 'served',
    ][$kitchenItem->status] ?? null;

    $nextStatusLabel = [
        'preparing' => 'Start Preparing',
        'ready' => 'Mark as Ready',
        'served' => 'Mark as Served',
    ][$nextStatus ?? ''] ?? null;
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.kitchen.index') }}"
               class="text-sm font-medium text-orange-600 hover:text-orange-700">
                ← Back to Kitchen Board
            </a>

            <h1 class="mt-2 text-2xl font-bold text-gray-900">
                Kitchen Item Details
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Manage preparation and kitchen operations.
            </p>
        </div>

        <span class="inline-flex w-fit rounded-full px-4 py-2 text-sm font-semibold {{ $statusClass }}">
            {{ ucfirst($kitchenItem->status) }}
        </span>
    </div>

    {{-- Order information --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-bold text-gray-900">Order Information</h2>

        <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-sm text-gray-500">Order Number</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ $order?->order_number ?? 'N/A' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Branch</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ $order?->branch?->name ?? 'N/A' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Order Type</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ ucfirst(str_replace('_', ' ', $order?->order_type ?? 'N/A')) }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Order Source</p>
                <p class="mt-1 font-semibold uppercase text-gray-900">
                    {{ $order?->order_source ?? 'N/A' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Table</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ $order?->restaurantTable?->table_number ?? 'N/A' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Customer</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ $order?->customer_name ?? 'Walk-in Customer' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Product information --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-bold text-gray-900">Product Information</h2>

        <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <p class="text-sm text-gray-500">Product</p>
                <p class="mt-1 text-lg font-bold text-gray-900">
                    {{ $orderItem?->product_name ?? 'N/A' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Variation</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ $orderItem?->variation_name ?? 'No variation' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">SKU</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ $orderItem?->product_sku ?? 'N/A' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Kitchen Quantity</p>
                <p class="mt-1 text-xl font-bold text-orange-600">
                    {{ number_format((float)$kitchenItem->quantity, 2) }}
                </p>
            </div>
        </div>

        {{-- Add-ons --}}
        @if($orderItem?->addOns && $orderItem->addOns->isNotEmpty())
            <div class="mt-6 border-t border-gray-100 pt-5">
                <h3 class="font-semibold text-gray-900">Add-ons</h3>

                <div class="mt-3 space-y-2">
                    @foreach($orderItem->addOns as $addOn)
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-4 py-3">
                            <span class="text-sm text-gray-700">
                                {{ $addOn->add_on_name ?? $addOn->name ?? 'Add-on' }}
                            </span>

                            <span class="text-sm font-semibold text-gray-900">
                                × {{ number_format((float)$addOn->quantity, 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Special instructions --}}
        @if($orderItem?->special_instructions)
            <div class="mt-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <h3 class="text-sm font-bold text-yellow-800">
                    Special Instructions
                </h3>

                <p class="mt-2 whitespace-pre-line text-sm text-yellow-900">
                    {{ $orderItem->special_instructions }}
                </p>
            </div>
        @endif
    </div>

    {{-- Preparation timeline --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-bold text-gray-900">Preparation Timeline</h2>

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-lg bg-blue-50 p-4">
                <p class="text-sm text-blue-700">Started At</p>
                <p class="mt-2 font-bold text-blue-900">
                    {{ $kitchenItem->started_at?->format('d M Y, h:i A') ?? 'Not started' }}
                </p>
            </div>

            <div class="rounded-lg bg-green-50 p-4">
                <p class="text-sm text-green-700">Ready At</p>
                <p class="mt-2 font-bold text-green-900">
                    {{ $kitchenItem->ready_at?->format('d M Y, h:i A') ?? 'Not ready' }}
                </p>
            </div>

            <div class="rounded-lg bg-gray-100 p-4">
                <p class="text-sm text-gray-600">Served At</p>
                <p class="mt-2 font-bold text-gray-900">
                    {{ $kitchenItem->served_at?->format('d M Y, h:i A') ?? 'Not served' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Status update --}}
    @can('updateStatus', $kitchenItem)
        @if($nextStatus)
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-gray-900">Update Preparation Status</h2>

                <form method="POST"
                      action="{{ route('admin.kitchen.status', $kitchenItem->id) }}"
                      class="mt-4">
                    @csrf
                    @method('PATCH')

                    <input type="hidden" name="status" value="{{ $nextStatus }}">

                    <button type="submit"
                            class="rounded-lg bg-orange-600 px-5 py-3 text-sm font-semibold text-white hover:bg-orange-700">
                        {{ $nextStatusLabel }}
                    </button>
                </form>
            </div>
        @endif
    @endcan

    {{-- Staff assignment --}}
    @can('assign', $kitchenItem)
        @if(!in_array($kitchenItem->status, ['served', 'cancelled'], true))
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-gray-900">Assign Kitchen Staff</h2>

                <form method="POST"
                      action="{{ route('admin.kitchen.assign', $kitchenItem->id) }}"
                      class="mt-4 flex flex-col gap-3 sm:flex-row">
                    @csrf
                    @method('PATCH')

                    <select name="assigned_to"
                            class="flex-1 rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Unassigned</option>

                        @foreach($staffMembers as $staff)
                            <option value="{{ $staff->id }}"
                                @selected((int)$kitchenItem->assigned_to === (int)$staff->id)>
                                {{ $staff->name }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit"
                            class="rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">
                        Save Assignment
                    </button>
                </form>
            </div>
        @endif
    @endcan

    {{-- Priority --}}
    @can('updatePriority', $kitchenItem)
        @if(!in_array($kitchenItem->status, ['served', 'cancelled'], true))
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-gray-900">Kitchen Priority</h2>

                <form method="POST"
                      action="{{ route('admin.kitchen.priority', $kitchenItem->id) }}"
                      class="mt-4 flex flex-col gap-3 sm:flex-row">
                    @csrf
                    @method('PATCH')

                    <input type="number"
                           name="priority"
                           min="0"
                           max="100"
                           value="{{ $kitchenItem->priority }}"
                           class="flex-1 rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">

                    <button type="submit"
                            class="rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">
                        Update Priority
                    </button>
                </form>

                <p class="mt-2 text-xs text-gray-500">
                    Higher numbers appear first on the kitchen board.
                </p>
            </div>
        @endif
    @endcan

    {{-- Kitchen notes --}}
    @can('updateNotes', $kitchenItem)
        @if(!in_array($kitchenItem->status, ['served', 'cancelled'], true))
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-gray-900">Kitchen Notes</h2>

                <form method="POST"
                      action="{{ route('admin.kitchen.notes', $kitchenItem->id) }}"
                      class="mt-4 space-y-3">
                    @csrf
                    @method('PATCH')

                    <textarea name="kitchen_notes"
                              rows="4"
                              maxlength="5000"
                              placeholder="Add internal kitchen notes..."
                              class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">{{ old('kitchen_notes', $kitchenItem->kitchen_notes) }}</textarea>

                    <button type="submit"
                            class="rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">
                        Save Kitchen Notes
                    </button>
                </form>
            </div>
        @endif
    @endcan

</div>
@endsection
