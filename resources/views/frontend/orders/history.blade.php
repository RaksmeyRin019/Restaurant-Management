@extends('layouts.frontend.app')

@section('title', 'My Orders')

@section('content')
<div class="min-h-[65vh] bg-gray-50 px-4 py-10">
    <div class="mx-auto max-w-4xl space-y-6">

        {{-- Page Header --}}
        <div>
            <h1 class="text-2xl font-bold text-gray-900">My Orders</h1>
            <p class="mt-2 text-sm text-gray-600">
                View and track orders placed or verified in this browser session.
            </p>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="rounded-lg bg-green-50 p-4 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if($orders->isEmpty())

            {{-- Empty State --}}
            <div class="rounded-2xl bg-white px-6 py-12 text-center shadow-sm">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-orange-100 text-3xl text-orange-600">
                    🛍
                </div>

                <h2 class="mt-5 text-xl font-bold text-gray-900">
                    No Orders Found
                </h2>

                <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
                    You haven't placed or verified any orders in this browser session yet.
                </p>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('frontend.orders.track') }}"
                       class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                        Track Existing Order
                    </a>

                    <a href="{{ route('frontend.menu.index') }}"
                       class="rounded-lg bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600">
                        Browse Menu
                    </a>
                </div>
            </div>

        @else

            {{-- Order Count --}}
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-600">
                    {{ $orders->count() }}
                    {{ Str::plural('Order', $orders->count()) }}
                </p>

                <form action="{{ route('frontend.orders.track.clear') }}"
                      method="POST"
                      onsubmit="return confirm('Are you sure you want to clear your order history?')">
                    @csrf

                    <button type="submit"
                            class="text-sm font-semibold text-red-600 hover:text-red-700">
                        Clear History
                    </button>
                </form>
            </div>

            {{-- Orders List --}}
            <div class="space-y-4">
                @foreach($orders as $order)
                    @php
                        $statusColors = [
                            'draft' => 'bg-gray-100 text-gray-700',
                            'pending' => 'bg-yellow-100 text-yellow-700',
                            'preparing' => 'bg-orange-100 text-orange-700',
                            'ready' => 'bg-blue-100 text-blue-700',
                            'completed' => 'bg-green-100 text-green-700',
                            'cancelled' => 'bg-red-100 text-red-700',
                        ];

                        $paymentColors = [
                            'paid' => 'bg-green-100 text-green-700',
                            'partially_paid' => 'bg-yellow-100 text-yellow-700',
                            'unpaid' => 'bg-red-100 text-red-700',
                            'refunded' => 'bg-purple-100 text-purple-700',
                        ];

                        $statusColor = $statusColors[$order->status]
                            ?? 'bg-gray-100 text-gray-700';

                        $paymentStatus = $order->payment_status ?? 'unpaid';

                        $paymentColor = $paymentColors[$paymentStatus]
                            ?? 'bg-gray-100 text-gray-700';

                        $itemCount = $order->items->sum('quantity');
                        $itemLines = $order->items->count();

                        $orderType = ucfirst(
                            str_replace('_', ' ', $order->order_type ?? 'N/A')
                        );
                    @endphp

                    <div class="rounded-2xl bg-white p-5 shadow-sm transition hover:shadow-md sm:p-6">

                        {{-- Order Header --}}
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-bold text-gray-900">
                                        #{{ $order->order_number }}
                                    </h2>

                                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusColor }}">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </div>

                                <p class="mt-2 text-sm text-gray-500">
                                    {{ $order->created_at?->format('d M Y, h:i A') }}
                                </p>
                            </div>

                            <div class="sm:text-right">
                                <p class="text-xs text-gray-500">Grand Total</p>

                                <p class="mt-1 text-lg font-bold text-orange-600">
                                    {{ $order->currency }}
                                    {{ number_format((float) $order->grand_total, 2) }}
                                </p>
                            </div>
                        </div>

                        {{-- Order Details --}}
                        <div class="mt-5 grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2 lg:grid-cols-4">

                            <div>
                                <p class="text-xs text-gray-500">Branch</p>
                                <p class="mt-1 text-sm font-semibold text-gray-900">
                                    {{ $order->branch?->name ?? 'N/A' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Order Type</p>
                                <p class="mt-1 text-sm font-semibold text-gray-900">
                                    {{ $orderType }}
                                </p>

                                @if($order->order_type === 'dine_in')
                                    <p class="mt-1 text-xs text-gray-500">
                                        Table:
                                        {{ $order->restaurantTable?->name ?: $order->restaurantTable?->table_number ?: 'N/A' }}
                                    </p>
                                @endif
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Items</p>
                                <p class="mt-1 text-sm font-semibold text-gray-900">
                                    {{ number_format((float) $itemCount, 2) }}
                                    {{ Str::plural('quantity', $itemCount) }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $itemLines }} different
                                    {{ Str::plural('item', $itemLines) }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Payment</p>
                                <div class="mt-1">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $paymentColor }}">
                                        {{ ucfirst(str_replace('_', ' ', $paymentStatus)) }}
                                    </span>
                                </div>
                            </div>

                        </div>

                        {{-- View Details --}}
                        <div class="mt-5 flex justify-end border-t border-gray-100 pt-4">
                            <a href="{{ route('frontend.orders.track.show', ['orderNumber' => $order->order_number]) }}"
                               class="inline-flex items-center rounded-lg bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600">
                                View Order Details
                                <span class="ml-2">→</span>
                            </a>
                        </div>

                    </div>
                @endforeach
            </div>

        @endif

    </div>
</div>
@endsection