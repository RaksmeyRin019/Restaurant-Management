@extends('layouts.frontend.app')

@section('title', 'Order Tracking')

@section('content')
@php
    $statuses = [
        'draft' => [
            'label' => 'Order Received',
            'description' => 'Your order has been received and is awaiting restaurant confirmation.',
        ],
        'pending' => [
            'label' => 'Order Confirmed',
            'description' => 'Your order has been confirmed and is waiting for kitchen preparation.',
        ],
        'preparing' => [
            'label' => 'Preparing',
            'description' => 'The kitchen is preparing your order.',
        ],
        'ready' => [
            'label' => 'Ready',
            'description' => 'Your order is ready.',
        ],
        'completed' => [
            'label' => 'Completed',
            'description' => 'Your order has been completed. Thank you for ordering!',
        ],
        'cancelled' => [
            'label' => 'Cancelled',
            'description' => 'This order has been cancelled.',
        ],
    ];

    $progressStatuses = ['draft', 'pending', 'preparing', 'ready', 'completed'];

    $currentStatus = $order->status;
    $currentIndex = array_search($currentStatus, $progressStatuses, true);

    $currentInfo = $statuses[$currentStatus] ?? [
        'label' => ucfirst(str_replace('_', ' ', $currentStatus)),
        'description' => 'Please contact the restaurant for more information.',
    ];

    $paymentStatus = $order->payment_status ?? 'unpaid';

    $paymentColors = [
        'paid' => 'bg-green-100 text-green-700',
        'partially_paid' => 'bg-yellow-100 text-yellow-700',
        'unpaid' => 'bg-red-100 text-red-700',
        'refunded' => 'bg-purple-100 text-purple-700',
    ];

    $paymentColor = $paymentColors[$paymentStatus] ?? 'bg-gray-100 text-gray-700';

    $statusColors = [
        'draft' => 'bg-gray-100 text-gray-700',
        'pending' => 'bg-yellow-100 text-yellow-700',
        'preparing' => 'bg-orange-100 text-orange-700',
        'ready' => 'bg-blue-100 text-blue-700',
        'completed' => 'bg-green-100 text-green-700',
        'cancelled' => 'bg-red-100 text-red-700',
    ];

    $statusColor = $statusColors[$currentStatus] ?? 'bg-gray-100 text-gray-700';

    $orderType = ucfirst(str_replace('_', ' ', $order->order_type ?? 'N/A'));
@endphp

<div class="min-h-[65vh] bg-gray-50 px-4 py-10">
    <div class="mx-auto max-w-3xl space-y-6">

        {{-- Order Status --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">

            <div class="text-center">

                @if($currentStatus === 'cancelled')
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100 text-3xl font-bold text-red-600">
                        !
                    </div>
                @elseif($currentStatus === 'completed')
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-3xl text-green-600">
                        ✓
                    </div>
                @else
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-orange-100 text-3xl text-orange-600">
                        ✓
                    </div>
                @endif

                <h1 class="mt-5 text-2xl font-bold text-gray-900">
                    {{ $currentInfo['label'] }}
                </h1>

                <p class="mt-2 text-sm text-gray-600">
                    {{ $currentInfo['description'] }}
                </p>

                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    <span class="text-sm text-gray-500">Order Number:</span>

                    <strong class="text-sm text-gray-900">
                        #{{ $order->order_number }}
                    </strong>

                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusColor }}">
                        {{ $currentInfo['label'] }}
                    </span>
                </div>

            </div>

            {{-- Progress Timeline --}}
            @if($currentStatus !== 'cancelled' && $currentIndex !== false)

                <div class="mt-10">

                    @foreach($progressStatuses as $index => $status)

                        @php
                            $isCompleted = $index <= $currentIndex;
                            $isCurrent = $index === $currentIndex;
                        @endphp

                        <div class="relative flex gap-4 pb-8 last:pb-0">

                            @if(!$loop->last)
                                <div class="absolute left-[15px] top-8 h-full w-0.5 {{ $index < $currentIndex ? 'bg-green-500' : 'bg-gray-200' }}"></div>
                            @endif

                            <div class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $isCompleted ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-500' }}">
                                @if($isCompleted)
                                    ✓
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </div>

                            <div class="pt-1">
                                <p class="font-semibold {{ $isCurrent ? 'text-orange-600' : ($isCompleted ? 'text-gray-900' : 'text-gray-400') }}">
                                    {{ $statuses[$status]['label'] }}

                                    @if($isCurrent)
                                        <span class="ml-2 rounded-full bg-orange-100 px-2 py-1 text-xs font-medium text-orange-700">
                                            Current
                                        </span>
                                    @endif
                                </p>

                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $statuses[$status]['description'] }}
                                </p>
                            </div>

                        </div>

                    @endforeach

                </div>

            @elseif($currentStatus === 'cancelled')

                <div class="mt-8 rounded-lg bg-red-50 p-4 text-center text-sm text-red-700">
                    Please contact {{ $restaurant->name }} if you need more information about this cancellation.
                </div>

            @endif

            {{-- Actions --}}
            <div class="mt-8 flex flex-wrap justify-center gap-3">

                <a
                    href="{{ route('frontend.orders.track.show', ['orderNumber' => $order->order_number]) }}"
                    class="inline-flex items-center justify-center rounded-lg bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600"
                >
                    <span class="mr-2">↻</span>
                    Refresh Status
                </a>

                <a
                    href="{{ route('frontend.orders.track') }}"
                    class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                >
                    Track Another Order
                </a>

                <a
                    href="{{ route('frontend.orders.history') }}"
                    class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                >
                    My Orders
                </a>

            </div>

        </div>

        {{-- Order Information --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm">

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
                    <span class="text-gray-500">Payment Status</span>

                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $paymentColor }}">
                        {{ ucfirst(str_replace('_', ' ', $paymentStatus)) }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-gray-500">Order Date</span>
                    <strong class="text-right text-gray-900">
                        {{ $order->created_at?->format('d M Y, h:i A') }}
                    </strong>
                </div>

            </div>

        </div>

        {{-- Order Items --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm">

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
                                    Quantity: {{ number_format((float) $item->quantity, 2) }}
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

            {{-- Order Summary --}}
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

                <div class="flex justify-between border-t border-gray-200 pt-4 text-lg font-bold text-gray-900">
                    <span>Grand Total</span>

                    <span class="text-orange-600">
                        {{ $order->currency }}
                        {{ number_format((float) $order->grand_total, 2) }}
                    </span>
                </div>

            </div>

        </div>

        {{-- Footer --}}
        <div class="text-center">
            <p class="text-sm text-gray-500">
                Thank you for ordering from {{ $restaurant->name }}!
            </p>
        </div>

    </div>
</div>
@endsection