@extends('layouts.frontend.app')

@section('title', 'Track Your Order')

@section('content')
<div class="min-h-[65vh] bg-gray-50 px-4 py-12">
    <div class="mx-auto max-w-xl">
        <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
            <div class="text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-orange-100 text-orange-600">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>

                <h1 class="mt-5 text-2xl font-bold text-gray-900">
                    Track Your Order
                </h1>

                <p class="mt-2 text-sm text-gray-500">
                    Enter your order number and phone number to check your order status.
                </p>
            </div>

            @if(session('error'))
                <div class="mt-6 rounded-lg bg-red-50 p-4 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div class="mt-6 rounded-lg bg-green-50 p-4 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            <form
                action="{{ route('frontend.orders.track.lookup') }}"
                method="POST"
                class="mt-8 space-y-5"
            >
                @csrf

                <div>
                    <label for="order_number" class="mb-2 block text-sm font-semibold text-gray-700">
                        Order Number
                    </label>

                    <input
                        type="text"
                        id="order_number"
                        name="order_number"
                        value="{{ old('order_number') }}"
                        placeholder="Enter your order number"
                        required
                        maxlength="100"
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                    >

                    @error('order_number')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="customer_phone" class="mb-2 block text-sm font-semibold text-gray-700">
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        id="customer_phone"
                        name="customer_phone"
                        value="{{ old('customer_phone') }}"
                        placeholder="Enter your phone number"
                        required
                        maxlength="30"
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
                    >

                    @error('customer_phone')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-orange-500 px-6 py-3 font-semibold text-white transition hover:bg-orange-600"
                >
                    Track Order
                </button>
            </form>

            <div class="mt-6 text-center">
                <a
                    href="{{ route('frontend.home') }}"
                    class="text-sm font-medium text-gray-500 transition hover:text-orange-600"
                >
                    Back to Home
                </a>
            </div>
        </div>
    </div>
</div>
@endsection