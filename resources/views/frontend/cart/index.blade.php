@extends('layouts.frontend.app')

@section('title', 'My Shopping Cart')

@section('content')

<div class="min-h-screen bg-slate-50 px-4 py-10 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl">

        {{-- Page Header --}}
        <div class="mb-8">
            <a href="{{ route('frontend.menu.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-600 transition hover:text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-4 w-4" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M15 19l-7-7 7-7"/>
                </svg>
                Continue Shopping
            </a>

            <div class="mt-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-600">
                        Your Selection
                    </p>

                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                        My Shopping Cart
                    </h1>

                    <p class="mt-2 text-sm text-slate-500">
                        Review your selected products before checkout.
                    </p>
                </div>

                @if($cart && $cart->items->isNotEmpty())
                    <span class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm">
                        {{ $cart->items->count() }} Product Lines
                    </span>
                @endif
            </div>
        </div>

        {{-- QR Table Information --}}
        @if($isQrOrdering && $qrTable && $qrSession)
            <div class="mb-8 overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 bg-emerald-50 px-5 py-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-xl">
                        🍽️
                    </span>

                    <div>
                        <h2 class="font-bold text-emerald-900">
                            Dine-in QR Order
                        </h2>

                        <p class="text-xs text-emerald-700">
                            Your order will be sent directly to this table.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-slate-400">Branch</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $qrTable->branch?->name ?? 'Unknown Branch' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Table</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $qrTable->name ?: $qrTable->table_number }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Session</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $qrSession->session_number }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Website Branch Information --}}
        @if(!$isQrOrdering && $cart && $cart->branch)
            <div class="mb-8 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl">
                    📍
                </span>

                <div>
                    <p class="text-xs font-medium text-slate-400">
                        Ordering From
                    </p>

                    <p class="mt-1 font-bold text-slate-900">
                        {{ $cart->branch->name }}
                    </p>
                </div>
            </div>
        @endif

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-bold">Please check the following:</p>

                <ul class="mt-2 list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!$cart || $cart->items->isEmpty())

            {{-- Empty Cart --}}
            <div class="rounded-3xl border border-slate-200 bg-white px-5 py-16 text-center shadow-sm sm:py-24">

                <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-emerald-50 text-5xl">
                    🛒
                </div>

                <h2 class="mt-7 text-2xl font-extrabold text-slate-900">
                    Your Cart is Empty
                </h2>

                <p class="mx-auto mt-3 max-w-md text-sm leading-6 text-slate-500">
                    Looks like you haven't added anything to your cart yet.
                    Explore our menu and discover something delicious.
                </p>

                @if($isQrOrdering && $qrTable)
                    <p class="mt-4 inline-flex rounded-full bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700">
                        Table: {{ $qrTable->name ?: $qrTable->table_number }}
                    </p>
                @endif

                <div class="mt-8">
                    <a href="{{ route('frontend.menu.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-7 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                        Browse Menu

                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-4 w-4" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M5 12h14m-7-7l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>

        @else

            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-3">

                {{-- Cart Items --}}
                <div class="space-y-5 lg:col-span-2">

                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-slate-900">
                            Cart Items
                        </h2>

                        <span class="text-sm text-slate-500">
                            {{ $cart->items->count() }} items
                        </span>
                    </div>

                    @foreach($cart->items as $item)

                        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                            <div class="p-5 sm:p-6">

                                <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">

                                    {{-- Product Information --}}
                                    <div class="min-w-0 flex-1">

                                        <div class="flex items-start gap-3">

                                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-2xl">
                                                🍽️
                                            </div>

                                            <div class="min-w-0">
                                                <h3 class="text-lg font-bold text-slate-900">
                                                    {{ $item->product_name }}
                                                </h3>

                                                @if($item->variation_name)
                                                    <p class="mt-1 text-sm text-slate-500">
                                                        Variation:
                                                        <span class="font-medium text-slate-700">
                                                            {{ $item->variation_name }}
                                                        </span>
                                                    </p>
                                                @endif

                                                @if($item->product_sku)
                                                    <p class="mt-1 text-xs text-slate-400">
                                                        SKU: {{ $item->product_sku }}
                                                    </p>
                                                @endif
                                            </div>

                                        </div>

                                        <div class="mt-5">
                                            <p class="text-xs font-medium text-slate-400">
                                                Unit Price
                                            </p>

                                            <p class="mt-1 font-semibold text-slate-800">
                                                {{ $cart->currency }}
                                                {{ number_format((float) $item->unit_price, 2) }}
                                            </p>
                                        </div>

                                        {{-- Selected Add-ons --}}
                                        @if($item->addOns->isNotEmpty())
                                            <div class="mt-5 rounded-xl bg-slate-50 p-4">

                                                <p class="mb-3 text-sm font-bold text-slate-800">
                                                    Selected Add-ons
                                                </p>

                                                <div class="space-y-2">
                                                    @foreach($item->addOns as $addOn)
                                                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">

                                                            <span class="text-slate-600">
                                                                {{ $addOn->add_on_name }}
                                                                × {{ number_format((float) $addOn->quantity, 2) }}
                                                            </span>

                                                            <span class="font-semibold text-slate-700">
                                                                {{ $cart->currency }}
                                                                {{ number_format((float) $addOn->total_price, 2) }}
                                                            </span>

                                                        </div>
                                                    @endforeach
                                                </div>

                                            </div>
                                        @endif

                                    </div>

                                    {{-- Quantity and Item Total --}}
                                    <div class="w-full shrink-0 sm:w-56 sm:text-right">

                                        <p class="text-xs font-medium text-slate-400">
                                            Item Subtotal
                                        </p>

                                        <p class="mt-1 text-xl font-extrabold text-emerald-600">
                                            {{ $cart->currency }}
                                            {{ number_format((float) $item->subtotal, 2) }}
                                        </p>

                                        {{-- Update Quantity --}}
                                        <form action="{{ route('frontend.cart.update', $item->id) }}"
                                              method="POST"
                                              class="mt-5">
                                            @csrf
                                            @method('PUT')

                                            <label for="quantity_{{ $item->id }}"
                                                   class="mb-2 block text-left text-xs font-bold text-slate-600 sm:text-right">
                                                Update Quantity
                                            </label>

                                            <div class="flex gap-2">
                                                <input
                                                    id="quantity_{{ $item->id }}"
                                                    type="number"
                                                    name="quantity"
                                                    value="{{ $item->quantity }}"
                                                    min="0.0001"
                                                    max="9999"
                                                    step="0.0001"
                                                    required
                                                    class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                                >

                                                <button type="submit"
                                                        class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-700">
                                                    Update
                                                </button>
                                            </div>
                                        </form>

                                        {{-- Remove Item --}}
                                        <form action="{{ route('frontend.cart.destroy', $item->id) }}"
                                              method="POST"
                                              class="mt-4">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    onclick="return confirm('Remove this product from your cart?')"
                                                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-500 transition hover:text-red-700">

                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                     class="h-4 w-4" fill="none"
                                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3m-9 0h12"/>
                                                </svg>

                                                Remove Item
                                            </button>
                                        </form>

                                    </div>
                                </div>
                            </div>
                        </article>

                    @endforeach

                    {{-- Clear Cart --}}
                    <div class="flex justify-end pt-2">
                        <form action="{{ route('frontend.cart.clear') }}"
                              method="POST">
                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                    onclick="return confirm('Are you sure you want to clear your entire cart?')"
                                    class="inline-flex items-center gap-2 text-sm font-semibold text-red-500 transition hover:text-red-700">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-4 w-4" fill="none"
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4h6v3m-9 0h12"/>
                                </svg>

                                Clear Entire Cart
                            </button>
                        </form>
                    </div>

                </div>

                {{-- Order Summary --}}
                <aside class="lg:col-span-1">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:sticky lg:top-24">

                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-extrabold text-slate-900">
                                Order Summary
                            </h2>

                            <span class="rounded-lg bg-emerald-50 p-2 text-emerald-600">
                                🧾
                            </span>
                        </div>

                        <div class="my-5 border-t border-slate-100"></div>

                        {{-- Item Count --}}
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-slate-500">
                                Total Quantity
                            </span>

                            <span class="font-semibold text-slate-800">
                                {{ number_format((float) $summary['item_count'], 2, '.', ',') }}
                            </span>
                        </div>

                        {{-- Subtotal --}}
                        <div class="mt-4 flex items-center justify-between gap-3 text-sm">
                            <span class="text-slate-500">
                                Subtotal
                            </span>

                            <span class="font-semibold text-slate-800">
                                {{ $cart->currency }}
                                {{ number_format((float) $summary['subtotal'], 2) }}
                            </span>
                        </div>

                        <div class="my-5 border-t border-slate-100"></div>

                        {{-- Total --}}
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-base font-bold text-slate-900">
                                Total
                            </span>

                            <span class="text-2xl font-extrabold text-emerald-600">
                                {{ $cart->currency }}
                                {{ number_format((float) $summary['subtotal'], 2) }}
                            </span>
                        </div>

                        <p class="mt-4 text-xs leading-5 text-slate-400">
                            Taxes, service charges, and final payment details will be calculated during checkout.
                        </p>

                        {{-- Checkout --}}
                        <a href="{{ route('frontend.checkout.index') }}"
                           class="mt-7 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 active:scale-[0.98]">

                            Proceed to Checkout

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-5 w-5" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M5 12h14m-7-7l7 7-7 7"/>
                            </svg>
                        </a>

                        <a href="{{ route('frontend.menu.index') }}"
                           class="mt-5 block text-center text-sm font-semibold text-emerald-600 transition hover:text-emerald-700">
                            Continue Shopping
                        </a>

                        {{-- Trust Information --}}
                        <div class="mt-7 border-t border-slate-100 pt-5">
                            <div class="flex items-center justify-center gap-2 text-xs text-slate-400">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-4 w-4" fill="none"
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 11c0 1.1-.9 2-2 2s-2-.9-2-2 2-2 2-2 2 .9 2 2zm0 0v3m7-5V7a7 7 0 10-14 0v4h14z"/>
                                </svg>

                                Secure checkout experience
                            </div>
                        </div>

                    </div>
                </aside>

            </div>

        @endif

    </div>
</div>

@endsection