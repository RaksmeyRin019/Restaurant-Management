@extends('layouts.frontend.app')

@section('title', 'Order Confirmation')

@section('content')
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

    $status = $order->status;
    $paymentStatus = $order->payment_status ?? 'unpaid';

    $statusColor = $statusColors[$status] ?? 'bg-gray-100 text-gray-700';
    $paymentColor = $paymentColors[$paymentStatus] ?? 'bg-gray-100 text-gray-700';

    $orderType = ucfirst(str_replace('_', ' ', $order->order_type ?? 'N/A'));
@endphp

<div class="min-h-[65vh] bg-gray-50 px-4 py-12">
    <div class="mx-auto max-w-3xl space-y-6">

        {{-- Success Header --}}
        <div class="rounded-2xl bg-white p-6 text-center shadow-sm sm:p-8">

            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-green-100 text-4xl font-bold text-green-600">
                ✓
            </div>

            <h1 class="mt-5 text-2xl font-bold text-gray-900 sm:text-3xl">
                Order Received!
            </h1>

            <p class="mt-3 text-gray-600">
                Thank you for ordering from {{ $restaurant->name }}.
            </p>

            <p class="mt-2 text-sm text-gray-500">
                @switch($status)
                    @case('draft')
                        Your order has been received and is waiting to be submitted.
                        @break

                    @case('pending')
                        Your order has been received and is waiting for preparation.
                        @break

                    @case('preparing')
                        Your order is currently being prepared by our kitchen.
                        @break

                    @case('ready')
                        Your order is ready. Please wait for service.
                        @break

                    @case('completed')
                        Your order has been completed. Thank you for dining with us!
                        @break

                    @case('cancelled')
                        This order has been cancelled. Please contact the restaurant if you need assistance.
                        @break

                    @default
                        Your order information has been received successfully.
                @endswitch
            </p>

            <div class="mt-6 inline-flex flex-col items-center rounded-xl bg-gray-50 px-8 py-4">
                <span class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Your Order Number
                </span>

                <strong class="mt-2 text-2xl font-bold text-orange-600">
                    #{{ $order->order_number }}
                </strong>
            </div>

            <div class="mt-5 flex flex-wrap justify-center gap-2">
                <span class="rounded-full px-4 py-2 text-xs font-semibold {{ $statusColor }}">
                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                </span>

                <span class="rounded-full px-4 py-2 text-xs font-semibold {{ $paymentColor }}">
                    Payment: {{ ucfirst(str_replace('_', ' ', $paymentStatus)) }}
                </span>
            </div>

        </div>

        {{-- Order Information --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">

            <h2 class="text-lg font-bold text-gray-900">
                Order Information
            </h2>

            <div class="mt-5 space-y-4 text-sm">

                <div class="flex justify-between gap-4">
                    <span class="text-gray-500">Customer</span>
                    <strong class="text-right text-gray-900">
                        {{ $order->customer_name }}
                    </strong>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-gray-500">Phone</span>
                    <strong class="text-right text-gray-900">
                        {{ $order->customer_phone }}
                    </strong>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-gray-500">Branch</span>
                    <strong class="text-right text-gray-900">
                        {{ $order->branch?->name ?? 'N/A' }}
                    </strong>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-gray-500">Order Type</span>
                    <strong class="text-right text-gray-900">
                        {{ $orderType }}
                    </strong>
                </div>

                @if($order->order_type === 'dine_in')

                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500">Table</span>
                        <strong class="text-right text-gray-900">
                            {{ $order->restaurantTable?->name ?: $order->restaurantTable?->table_number ?: 'N/A' }}
                        </strong>
                    </div>

                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500">Table Session</span>
                        <strong class="text-right text-gray-900">
                            {{ $order->tableSession?->session_number ?? 'N/A' }}
                        </strong>
                    </div>

                @endif

                <div class="flex justify-between gap-4">
                    <span class="text-gray-500">Order Date</span>
                    <strong class="text-right text-gray-900">
                        {{ $order->created_at?->format('d M Y, h:i A') }}
                    </strong>
                </div>

            </div>

        </div>

        {{-- Order Items --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">

            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-gray-900">
                    Order Items
                </h2>

                <span class="text-sm text-gray-500">
                    {{ $order->items->count() }}
                    {{ Str::plural('item', $order->items->count()) }}
                </span>
            </div>

            <div class="mt-5 divide-y divide-gray-100">

                @forelse($order->items as $item)

                    <div class="py-4">

                        <div class="flex justify-between gap-4">

                            <div class="min-w-0">
                                <p class="font-semibold text-gray-900">
                                    {{ $item->product_name }}
                                </p>

                                @if($item->variation_name)
                                    <p class="mt-1 text-sm text-gray-500">
                                        {{ $item->variation_name }}
                                    </p>
                                @endif

                                <p class="mt-1 text-sm text-gray-500">
                                    Quantity:
                                    {{ number_format((float) $item->quantity, 2) }}
                                </p>
                            </div>

                            <strong class="whitespace-nowrap text-gray-900">
                                {{ $order->currency }}
                                {{ number_format((float) $item->line_total, 2) }}
                            </strong>

                        </div>

                        {{-- Add-ons --}}
                        @if($item->addOns->isNotEmpty())

                            <div class="mt-3 rounded-lg bg-gray-50 p-3">

                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Add-ons
                                </p>

                                <div class="space-y-2">
                                    @foreach($item->addOns as $addOn)
                                        <div class="flex justify-between gap-3 text-sm text-gray-600">
                                            <span>
                                                + {{ $addOn->add_on_name }}
                                            </span>

                                            <span>
                                                {{ number_format((float) $addOn->quantity, 2) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>

                            </div>

                        @endif

                    </div>

                @empty

                    <p class="py-6 text-center text-sm text-gray-500">
                        No order items found.
                    </p>

                @endforelse

            </div>

            {{-- Financial Summary --}}
            <div class="mt-5 space-y-3 border-t border-gray-200 pt-5 text-sm">

                <div class="flex justify-between text-gray-600">
                    <span>Subtotal</span>
                    <span>
                        {{ $order->currency }}
                        {{ number_format((float) $order->subtotal, 2) }}
                    </span>
                </div>

                <div class="flex justify-between text-gray-600">
                    <span>Discount</span>
                    <span>
                        {{ $order->currency }}
                        {{ number_format((float) $order->discount_amount, 2) }}
                    </span>
                </div>

                <div class="flex justify-between text-gray-600">
                    <span>Tax</span>
                    <span>
                        {{ $order->currency }}
                        {{ number_format((float) $order->tax_amount, 2) }}
                    </span>
                </div>

                @if((float) $order->service_charge > 0)
                    <div class="flex justify-between text-gray-600">
                        <span>Service Charge</span>
                        <span>
                            {{ $order->currency }}
                            {{ number_format((float) $order->service_charge, 2) }}
                        </span>
                    </div>
                @endif

                <div class="flex justify-between border-t border-gray-200 pt-4 text-lg font-bold text-gray-900">
                    <span>Grand Total</span>

                    <span class="text-orange-600">
                        {{ $order->currency }}
                        {{ number_format((float) $order->grand_total, 2) }}
                    </span>
                </div>

            </div>

        </div>

        {{-- Next Steps --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">

            <h2 class="text-lg font-bold text-gray-900">
                What's Next?
            </h2>

            <div class="mt-4 space-y-3">

                <div class="flex gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-orange-100 text-sm font-bold text-orange-600">
                        1
                    </span>

                    <p class="text-sm text-gray-600">
                        The restaurant will review and confirm your order.
                    </p>
                </div>

                <div class="flex gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-orange-100 text-sm font-bold text-orange-600">
                        2
                    </span>

                    <p class="text-sm text-gray-600">
                        You can track your order status from the order tracking page.
                    </p>
                </div>

                <div class="flex gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-orange-100 text-sm font-bold text-orange-600">
                        3
                    </span>

                    <p class="text-sm text-gray-600">
                        Follow the order progress until it is ready or completed.
                    </p>
                </div>

            </div>

            {{-- Navigation --}}
            <div class="mt-7 flex flex-col gap-3 sm:flex-row">

                <a
                    href="{{ route('frontend.orders.track.show', ['orderNumber' => $order->order_number]) }}"
                    class="inline-flex flex-1 items-center justify-center rounded-lg bg-orange-500 px-6 py-3 text-sm font-semibold text-white transition hover:bg-orange-600"
                >
                    Track My Order
                    <span class="ml-2">→</span>
                </a>

                <a
                    href="{{ route('frontend.orders.history') }}"
                    class="inline-flex flex-1 items-center justify-center rounded-lg border border-gray-300 px-6 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                >
                    My Orders
                </a>

                <a
                    href="{{ route('frontend.menu.index') }}"
                    class="inline-flex flex-1 items-center justify-center rounded-lg border border-gray-300 px-6 py-3 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                >
                    Browse Menu
                </a>

            </div>

        </div>

        <div class="text-center">
            <p class="text-sm text-gray-500">
                Thank you for ordering from {{ $restaurant->name }}!
            </p>
        </div>

    </div>
</div>
@endsection