@extends('layouts.frontend.app')

@section('title', 'Checkout')

@section('content')

<div class="min-h-screen bg-slate-50 px-4 py-10 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl">

        {{-- Header --}}
        <div class="mb-8">
            <a href="{{ route('frontend.cart.index') }}"
               class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-600 hover:text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-4 w-4" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M15 19l-7-7 7-7"/>
                </svg>
                Back to Cart
            </a>

            <p class="mt-5 text-xs font-bold uppercase tracking-wider text-emerald-600">
                Almost There
            </p>

            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                Checkout
            </h1>

            <p class="mt-3 text-sm text-slate-500">
                Enter your information and review your order before confirming.
            </p>
        </div>

        {{-- Checkout Steps --}}
        <div class="mb-8 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">
                1
            </div>

            <div>
                <p class="text-sm font-bold text-slate-900">Customer Details</p>
                <p class="text-xs text-slate-400">Provide your contact information</p>
            </div>

            <div class="mx-2 h-px flex-1 bg-slate-200"></div>

            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-500">
                2
            </div>

            <div>
                <p class="text-sm font-bold text-slate-700">Confirmation</p>
                <p class="text-xs text-slate-400">Review your order</p>
            </div>
        </div>

        {{-- QR / Order Type Information --}}
        @if($isQrCheckout)
            <div class="mb-8 overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm">

                <div class="flex items-center gap-3 bg-emerald-50 px-5 py-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-2xl">
                        🍽️
                    </span>

                    <div>
                        <h2 class="font-bold text-emerald-900">
                            Dine-in QR Order
                        </h2>

                        <p class="mt-1 text-xs text-emerald-700">
                            Your order is connected to your scanned table.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-slate-400">Branch</p>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ $qrTable->branch?->name ?? 'N/A' }}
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
        @else
            <div class="mb-8 flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-2xl">
                    🛍️
                </div>

                <div>
                    <h2 class="font-bold text-slate-900">
                        Takeaway Order
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Your order will be prepared for pickup.
                    </p>
                </div>
            </div>
        @endif

        {{-- Validation Errors --}}
        @if($errors->any())
            <div class="mb-8 rounded-xl border border-red-200 bg-red-50 p-5">
                <div class="flex items-start gap-3">
                    <span class="text-xl">⚠️</span>

                    <div>
                        <h3 class="font-bold text-red-800">
                            Please correct the following information
                        </h3>

                        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-3">

            {{-- Customer Form --}}
            <div class="space-y-6 lg:col-span-2">

                <form id="checkout-form"
                      action="{{ route('frontend.checkout.store') }}"
                      method="POST">
                    @csrf

                    {{-- Customer Information --}}
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">

                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-5 w-5" fill="none"
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m12-13a4 4 0 11-8 0 4 4 0 018 0zm2 13v-2a4 4 0 00-3-3.87"/>
                                </svg>
                            </div>

                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    Customer Information
                                </h2>

                                <p class="text-xs text-slate-400">
                                    How can we contact you?
                                </p>
                            </div>
                        </div>

                        <div class="mt-7 grid grid-cols-1 gap-5 sm:grid-cols-2">

                            {{-- Name --}}
                            <div>
                                <label for="customer_name"
                                       class="mb-2 block text-sm font-bold text-slate-700">
                                    Full Name
                                    <span class="text-red-500">*</span>
                                </label>

                                <input
                                    id="customer_name"
                                    type="text"
                                    name="customer_name"
                                    value="{{ old('customer_name', auth()->user()?->name) }}"
                                    required
                                    maxlength="150"
                                    autocomplete="name"
                                    placeholder="Enter your full name"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500"
                                >

                                @error('customer_name')
                                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Phone --}}
                            <div>
                                <label for="customer_phone"
                                       class="mb-2 block text-sm font-bold text-slate-700">
                                    Phone Number
                                    <span class="text-red-500">*</span>
                                </label>

                                <input
                                    id="customer_phone"
                                    type="tel"
                                    name="customer_phone"
                                    value="{{ old('customer_phone', auth()->user()?->phone) }}"
                                    required
                                    maxlength="30"
                                    autocomplete="tel"
                                    placeholder="Enter your phone number"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500"
                                >

                                @error('customer_phone')
                                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                        </div>
                    </section>

                    {{-- Order Type --}}
                    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">

                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-5 w-5" fill="none"
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M3 10h18M5 10l1 10h12l1-10M9 10V6a3 3 0 016 0v4"/>
                                </svg>
                            </div>

                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    Order Type
                                </h2>

                                <p class="text-xs text-slate-400">
                                    Your preferred order arrangement
                                </p>
                            </div>
                        </div>

                        @if($isQrCheckout)

                            {{-- Preserve Existing Backend Contract --}}
                            <input type="hidden" name="order_type" value="dine_in">

                            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-5">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-xl">
                                        🍽️
                                    </span>

                                    <div>
                                        <p class="font-bold text-emerald-900">
                                            Dine In
                                        </p>

                                        <p class="mt-1 text-xs text-emerald-700">
                                            Your order will be associated with your scanned table.
                                        </p>
                                    </div>
                                </div>
                            </div>

                        @else

                            <input type="hidden" name="order_type" value="dine_in">

                            <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-5">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-xl">
                                        🛍️
                                    </span>

                                    <div>
                                        <p class="font-bold text-slate-900">
                                            Takeaway
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">
                                            Prepare my order for pickup.
                                        </p>
                                    </div>
                                </div>
                            </div>

                        @endif

                    </section>

                    {{-- Order Notes --}}
                    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">

                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-5 w-5" fill="none"
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M8 10h8M8 14h5m-9 7l3.5-3.5H19a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14z"/>
                                </svg>
                            </div>

                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    Order Notes
                                </h2>

                                <p class="text-xs text-slate-400">
                                    Special instructions (optional)
                                </p>
                            </div>
                        </div>

                        <textarea
                            name="notes"
                            rows="4"
                            maxlength="1000"
                            placeholder="Example: No spicy food, less sugar, extra sauce..."
                            class="mt-6 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500"
                        >{{ old('notes') }}</textarea>

                        @error('notes')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <p class="mt-2 text-right text-xs text-slate-400">
                            Maximum 1000 characters
                        </p>

                    </section>

                </form>

            </div>

            {{-- Order Summary --}}
            <aside class="lg:col-span-1">

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:sticky lg:top-24">

                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-extrabold text-slate-900">
                                Order Summary
                            </h2>

                            <p class="mt-1 text-xs text-slate-400">
                                Review your selected items
                            </p>
                        </div>

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-xl">
                            🧾
                        </span>
                    </div>

                    <div class="my-5 border-t border-slate-100"></div>

                    {{-- Cart Items --}}
                    <div class="max-h-96 space-y-5 overflow-y-auto pr-1">

                        @foreach($cart->items as $item)

                            <div>
                                <div class="flex items-start justify-between gap-3">

                                    <div class="min-w-0 flex-1">
                                        <p class="font-bold text-slate-800">
                                            {{ $item->product_name }}
                                        </p>

                                        @if($item->variation_name)
                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ $item->variation_name }}
                                            </p>
                                        @endif

                                        <p class="mt-1 text-xs text-slate-400">
                                            Quantity:
                                            {{ number_format((float) $item->quantity, 2) }}
                                        </p>
                                    </div>

                                    <p class="shrink-0 text-sm font-bold text-slate-800">
                                        {{ number_format((float) $item->subtotal, 2) }}
                                        {{ $cart->currency }}
                                    </p>

                                </div>

                                {{-- Add-ons --}}
                                @if($item->addOns->isNotEmpty())
                                    <div class="mt-3 space-y-2 rounded-xl bg-slate-50 p-3">

                                        @foreach($item->addOns as $addOn)
                                            <div class="flex justify-between gap-2 text-xs">

                                                <span class="text-slate-500">
                                                    + {{ $addOn->add_on_name }}
                                                    × {{ number_format((float) $addOn->quantity, 2) }}
                                                </span>

                                                <span class="shrink-0 font-medium text-slate-700">
                                                    {{ number_format((float) $addOn->total_price, 2) }}
                                                </span>

                                            </div>
                                        @endforeach

                                    </div>
                                @endif
                            </div>

                        @endforeach

                    </div>

                    <div class="my-5 border-t border-slate-100"></div>

                    {{-- Item Count --}}
                    <div class="flex justify-between gap-3 text-sm">
                        <span class="text-slate-500">Total Items</span>

                        <span class="font-semibold text-slate-800">
                            {{ number_format((float) $summary['item_count'], 2) }}
                        </span>
                    </div>

                    {{-- Subtotal --}}
                    <div class="mt-4 flex justify-between gap-3 text-sm">
                        <span class="text-slate-500">Subtotal</span>

                        <span class="font-semibold text-slate-800">
                            {{ number_format((float) $summary['subtotal'], 2) }}
                            {{ $cart->currency }}
                        </span>
                    </div>

                    <div class="my-5 border-t border-slate-100"></div>

                    {{-- Total --}}
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-base font-bold text-slate-900">
                            Total
                        </span>

                        <span class="text-2xl font-extrabold text-emerald-600">
                            {{ number_format((float) $summary['subtotal'], 2) }}
                            {{ $cart->currency }}
                        </span>
                    </div>

                    <div class="mt-4 rounded-xl bg-slate-50 p-3">
                        <p class="text-xs leading-5 text-slate-500">
                            Taxes and service charges will be calculated by the server when your order is created.
                        </p>
                    </div>

                    {{-- Place Order --}}
                    <button
                        type="submit"
                        form="checkout-form"
                        class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-4 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                    >
                        Place Order

                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-5 w-5" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M5 12h14m-7-7l7 7-7 7"/>
                        </svg>
                    </button>

                    <a href="{{ route('frontend.cart.index') }}"
                       class="mt-5 block text-center text-sm font-semibold text-emerald-600 hover:text-emerald-700">
                        Edit Cart
                    </a>

                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <div class="flex items-center justify-center gap-2 text-xs text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="h-4 w-4" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 11c0 1.1-.9 2-2 2s-2-.9-2-2 2-2 2-2 2 .9 2 2zm0 0v3m7-5V7a7 7 0 10-14 0v4h14z"/>
                            </svg>

                            Your order information is securely submitted.
                        </div>
                    </div>

                </div>

            </aside>

        </div>

    </div>
</div>

@endsection
