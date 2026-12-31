@extends('layouts.backend..app')

@section('title', 'Order Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Order Management</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage restaurant orders and POS transactions.
            </p>
        </div>

        @can('create', App\Models\Order::class)
            <a href="{{ route('admin.orders.create') }}"
               class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                + Create Order
            </a>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('admin.orders.index') }}"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">
                    Search
                </label>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Order number, customer..."
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">
                    Branch
                </label>
                <select name="branch_id"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">All Branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected(request('branch_id') == $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">
                    Status
                </label>
                <select name="status"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">All Statuses</option>
                    @foreach([
                        'draft' => 'Draft',
                        'pending' => 'Pending',
                        'preparing' => 'Preparing',
                        'ready' => 'Ready',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ] as $value => $label)
                        <option value="{{ $value }}"
                            @selected(request('status') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">
                    Order Type
                </label>
                <select name="order_type"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">All Types</option>
                    <option value="dine_in" @selected(request('order_type') === 'dine_in')>
                        Dine In
                    </option>
                    <option value="takeaway" @selected(request('order_type') === 'takeaway')>
                        Takeaway
                    </option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">
                    From Date
                </label>
                <input type="date"
                       name="date_from"
                       value="{{ request('date_from') }}"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">
                    To Date
                </label>
                <input type="date"
                       name="date_to"
                       value="{{ request('date_to') }}"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
            </div>

            <div class="flex items-end gap-2 lg:col-span-2">
                <button type="submit"
                        class="rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-900">
                    Filter Orders
                </button>

                <a href="{{ route('admin.orders.index') }}"
                   class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Orders Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Order
                        </th>
                        <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Customer
                        </th>
                        <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Branch
                        </th>
                        <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Type
                        </th>
                        <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Total
                        </th>
                        <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Status
                        </th>
                        <th class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        <tr class="transition hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ $order->order_number }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $order->ordered_at?->format('d M Y, h:i A') }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="text-sm font-medium text-slate-800">
                                    {{ $order->customer_name ?: 'Walk-in Customer' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $order->customer_phone ?: 'No phone' }}
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ $order->branch?->name ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ ucfirst(str_replace('_', ' ', $order->order_type)) }}
                                </span>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ strtoupper($order->order_source) }}
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ number_format((float) $order->grand_total, 2) }}
                                </p>
                                <p class="text-xs text-slate-400">
                                    {{ $order->currency }}
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @php
                                    $statusClasses = [
                                        'draft' => 'bg-slate-100 text-slate-700',
                                        'pending' => 'bg-amber-100 text-amber-700',
                                        'preparing' => 'bg-blue-100 text-blue-700',
                                        'ready' => 'bg-emerald-100 text-emerald-700',
                                        'completed' => 'bg-green-100 text-green-700',
                                        'cancelled' => 'bg-red-100 text-red-700',
                                    ];

                                    $statusClass = $statusClasses[$order->status]
                                        ?? 'bg-slate-100 text-slate-600';
                                @endphp

                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('view', $order)
                                        <a href="{{ route('admin.orders.show', $order->id) }}"
                                           class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $order)
                                        <a href="{{ route('admin.orders.edit', $order->id) }}"
                                           class="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                            Edit
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <p class="font-semibold text-slate-700">
                                    No orders found
                                </p>
                                <p class="mt-1 text-sm text-slate-400">
                                    Orders will appear here when created.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
