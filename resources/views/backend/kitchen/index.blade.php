@extends('layouts.backend.app')

@section('title', 'Kitchen Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Kitchen Display</h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage incoming orders and kitchen preparation.
            </p>
        </div>

        <div class="rounded-lg bg-orange-50 px-4 py-3 text-sm font-medium text-orange-700">
            <span class="mr-1">●</span>
            Kitchen Order Board
        </div>
    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('admin.kitchen.index') }}"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <label for="branch_id" class="mb-1 block text-sm font-medium text-gray-700">
                    Branch
                </label>
                <select name="branch_id" id="branch_id"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">All branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected((string)($filters['branch_id'] ?? '') === (string)$branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                    Item Status
                </label>
                <select name="status" id="status"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">All active statuses</option>
                    @foreach(['pending', 'preparing', 'ready', 'served'] as $status)
                        <option value="{{ $status }}"
                            @selected(($filters['status'] ?? '') === $status)>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="order_type" class="mb-1 block text-sm font-medium text-gray-700">
                    Order Type
                </label>
                <select name="order_type" id="order_type"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">All types</option>
                    <option value="dine_in" @selected(($filters['order_type'] ?? '') === 'dine_in')>
                        Dine In
                    </option>
                    <option value="takeaway" @selected(($filters['order_type'] ?? '') === 'takeaway')>
                        Takeaway
                    </option>
                    <option value="delivery" @selected(($filters['order_type'] ?? '') === 'delivery')>
                        Delivery
                    </option>
                </select>
            </div>

            <div>
                <label for="order_source" class="mb-1 block text-sm font-medium text-gray-700">
                    Order Source
                </label>
                <select name="order_source" id="order_source"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">All sources</option>
                    <option value="pos" @selected(($filters['order_source'] ?? '') === 'pos')>
                        POS
                    </option>
                    <option value="qr" @selected(($filters['order_source'] ?? '') === 'qr')>
                        QR Ordering
                    </option>
                    <option value="online" @selected(($filters['order_source'] ?? '') === 'online')>
                        Online
                    </option>
                </select>
            </div>

            <div>
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>
                <input type="text" name="search" id="search"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Order number, product, customer..."
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
            </div>

            <div>
                <label for="date_from" class="mb-1 block text-sm font-medium text-gray-700">
                    From Date
                </label>
                <input type="date" name="date_from" id="date_from"
                       value="{{ $filters['date_from'] ?? '' }}"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
            </div>

            <div>
                <label for="date_to" class="mb-1 block text-sm font-medium text-gray-700">
                    To Date
                </label>
                <input type="date" name="date_to" id="date_to"
                       value="{{ $filters['date_to'] ?? '' }}"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="flex-1 rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                    Filter
                </button>
                <a href="{{ route('admin.kitchen.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @php
            $statusCounts = [
                'pending' => $kitchenItems->getCollection()->where('status', 'pending')->count(),
                'preparing' => $kitchenItems->getCollection()->where('status', 'preparing')->count(),
                'ready' => $kitchenItems->getCollection()->where('status', 'ready')->count(),
                'served' => $kitchenItems->getCollection()->where('status', 'served')->count(),
            ];
        @endphp

        @foreach($statusCounts as $status => $count)
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">{{ ucfirst($status) }}</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $count }}</p>
                <p class="mt-1 text-xs text-gray-400">On this page</p>
            </div>
        @endforeach
    </div>

    {{-- Kitchen Items --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-gray-900">Incoming Kitchen Items</h2>
            <span class="text-sm text-gray-500">
                {{ $kitchenItems->total() }} total items
            </span>
        </div>

        @forelse($kitchenItems as $kitchenItem)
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
            @endphp

            @if($orderItem && $order)
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

                    <div class="flex flex-col gap-3 border-b border-gray-100 bg-gray-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-base font-bold text-gray-900">
                                    {{ $order->order_number }}
                                </span>

                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ ucfirst($kitchenItem->status) }}
                                </span>

                                @if($kitchenItem->priority > 0)
                                    <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">
                                        Priority {{ $kitchenItem->priority }}
                                    </span>
                                @endif
                            </div>

                            <p class="mt-1 text-xs text-gray-500">
                                {{ $order->branch?->name ?? 'Branch unavailable' }}
                                · {{ ucfirst(str_replace('_', ' ', $order->order_type ?? '')) }}
                                · {{ strtoupper($order->order_source ?? 'POS') }}
                            </p>
                        </div>

                        <div class="text-sm text-gray-500">
                            {{ $kitchenItem->created_at?->format('d M Y, h:i A') }}
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-3">

                        {{-- Product information --}}
                        <div class="lg:col-span-2">
                            <h3 class="text-lg font-bold text-gray-900">
                                {{ $orderItem->product_name }}
                            </h3>

                            @if($orderItem->variation_name)
                                <p class="mt-1 text-sm text-gray-500">
                                    Variation: {{ $orderItem->variation_name }}
                                </p>
                            @endif

                            <div class="mt-3 inline-flex items-center rounded-lg bg-orange-50 px-4 py-2">
                                <span class="text-sm text-orange-700">Quantity:</span>
                                <span class="ml-2 text-lg font-bold text-orange-800">
                                    {{ number_format((float)$kitchenItem->quantity, 2) }}
                                </span>
                            </div>

                            @if($orderItem->special_instructions)
                                <div class="mt-4 rounded-lg border border-yellow-200 bg-yellow-50 p-3">
                                    <p class="text-xs font-bold uppercase text-yellow-800">
                                        Special Instructions
                                    </p>
                                    <p class="mt-1 whitespace-pre-line text-sm text-yellow-900">
                                        {{ $orderItem->special_instructions }}
                                    </p>
                                </div>
                            @endif

                            @if($kitchenItem->kitchen_notes)
                                <div class="mt-3 rounded-lg border border-blue-200 bg-blue-50 p-3">
                                    <p class="text-xs font-bold uppercase text-blue-800">
                                        Kitchen Notes
                                    </p>
                                    <p class="mt-1 whitespace-pre-line text-sm text-blue-900">
                                        {{ $kitchenItem->kitchen_notes }}
                                    </p>
                                </div>
                            @endif
                        </div>

                        {{-- Preparation information --}}
                        <div class="space-y-3 rounded-lg bg-gray-50 p-4">
                            <div>
                                <p class="text-xs text-gray-500">Assigned Staff</p>
                                <p class="mt-1 text-sm font-semibold text-gray-800">
                                    {{ $kitchenItem->assignedUser?->name ?? 'Not assigned' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Started At</p>
                                <p class="mt-1 text-sm font-semibold text-gray-800">
                                    {{ $kitchenItem->started_at?->format('h:i A') ?? 'Not started' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Ready At</p>
                                <p class="mt-1 text-sm font-semibold text-gray-800">
                                    {{ $kitchenItem->ready_at?->format('h:i A') ?? 'Not ready' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Served At</p>
                                <p class="mt-1 text-sm font-semibold text-gray-800">
                                    {{ $kitchenItem->served_at?->format('h:i A') ?? 'Not served' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

                        <a href="{{ route('admin.kitchen.show', $kitchenItem->id) }}"
                           class="text-sm font-semibold text-orange-600 hover:text-orange-700">
                            View Details
                        </a>

                        @if($nextStatus)
                            <form method="POST"
                                  action="{{ route('admin.kitchen.status', $kitchenItem->id) }}">
                                @csrf
                                @method('PATCH')

                                <input type="hidden" name="status" value="{{ $nextStatus }}">

                                <button type="submit"
                                        class="w-full rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700 sm:w-auto">
                                    @if($nextStatus === 'preparing')
                                        Start Preparing
                                    @elseif($nextStatus === 'ready')
                                        Mark as Ready
                                    @else
                                        Mark as Served
                                    @endif
                                </button>
                            </form>
                        @else
                            <span class="text-sm font-semibold text-green-700">
                                <span class="mr-1">✓</span> Completed
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-orange-50 text-2xl">
                    🍳
                </div>
                <h3 class="mt-4 text-lg font-semibold text-gray-900">
                    No kitchen items found
                </h3>
                <p class="mt-1 text-sm text-gray-500">
                    New submitted orders will appear here.
                </p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div>
        {{ $kitchenItems->withQueryString()->links() }}
    </div>

</div>
@endsection
