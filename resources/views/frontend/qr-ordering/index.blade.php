@extends('layouts.frontend.app')

@section('title', 'Table Ordering')

@section('content')

<div class="min-h-screen bg-slate-50 px-4 py-10 sm:py-14">

    <div class="mx-auto max-w-2xl">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 p-4 text-green-800">
                <span class="text-xl">✓</span>
                <div class="text-sm font-medium">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-700">
                <p class="font-semibold">Something needs your attention</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">

            {{-- Restaurant Header --}}
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 px-6 py-10 text-center text-white sm:px-10">

                @if($restaurant->logo)
                    <img
                        src="{{ asset('storage/' . $restaurant->logo) }}"
                        alt="{{ $restaurant->name }}"
                        class="mx-auto h-24 w-24 rounded-full border-4 border-white/40 bg-white object-cover shadow-lg"
                    >
                @else
                    <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full border-4 border-white/40 bg-white/20 text-4xl font-extrabold">
                        {{ strtoupper(substr($restaurant->name, 0, 1)) }}
                    </div>
                @endif

                <h1 class="mt-5 text-3xl font-extrabold tracking-tight">
                    {{ $restaurant->name }}
                </h1>

                <p class="mx-auto mt-3 max-w-md text-sm leading-6 text-orange-50 sm:text-base">
                    Welcome! Enjoy a convenient dining experience.
                    Browse our menu and order directly from your table.
                </p>

                <div class="mt-5 inline-flex items-center gap-2 rounded-full bg-white/20 px-4 py-2 text-sm font-semibold">
                    <span>QR TABLE ORDERING</span>
                </div>

            </div>

            <div class="space-y-7 p-5 sm:p-8">

                {{-- Table Information --}}
                <section>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">
                                Your Dining Table
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Please confirm your table information.
                            </p>
                        </div>

                        <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-700">
                            DINE IN
                        </span>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">

                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Branch
                            </p>
                            <p class="mt-2 break-words font-bold text-slate-900">
                                {{ $branch->name }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-orange-50 p-4">
                            <p class="text-xs font-medium uppercase tracking-wide text-orange-700">
                                Table
                            </p>
                            <p class="mt-2 break-words text-lg font-extrabold text-orange-700">
                                {{ $table->name ?: $table->table_number }}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                Capacity
                            </p>
                            <p class="mt-2 font-bold text-slate-900">
                                {{ $table->capacity }} guests
                            </p>
                        </div>

                    </div>
                </section>

                <div class="border-t border-slate-100"></div>

                {{-- Session Section --}}
                <section>

                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            Table Session
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Start a new session or join your group's existing session.
                        </p>
                    </div>

                    @if($activeSession)

                        {{-- Active Session --}}
                        <div class="mt-5 rounded-2xl border border-green-200 bg-green-50 p-5">

                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100 text-xl text-green-700">
                                    ✓
                                </span>

                                <div>
                                    <span class="text-sm font-bold text-green-800">
                                        Active Table Session
                                    </span>
                                    <p class="text-xs text-green-700">
                                        Your table already has an active session.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 rounded-xl bg-white p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Session Number
                                </p>
                                <p class="mt-1 text-lg font-extrabold text-slate-900">
                                    {{ $activeSession->session_number }}
                                </p>
                            </div>

                            @if($hasJoinedSession)

                                <div class="mt-4 rounded-xl bg-green-100 p-3 text-sm text-green-800">
                                    You have already joined this table session.
                                </div>

                                <a
                                    href="{{ route('frontend.qr.menu', ['qrToken' => request()->route('qrToken')]) }}"
                                    class="mt-5 flex w-full items-center justify-center rounded-xl bg-orange-600 px-5 py-4 text-center font-bold text-white shadow-sm transition hover:bg-orange-700"
                                >
                                    Continue to Menu
                                    <span class="ml-2">→</span>
                                </a>

                            @else

                                <p class="mt-4 text-sm leading-6 text-slate-600">
                                    Join this session to order food with the other guests at your table.
                                </p>

                                <form
                                    method="POST"
                                    action="{{ route('frontend.qr.join', ['qrToken' => request()->route('qrToken')]) }}"
                                    class="mt-5"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="w-full rounded-xl bg-orange-600 px-5 py-4 font-bold text-white shadow-sm transition hover:bg-orange-700"
                                    >
                                        Join Table Session →
                                    </button>
                                </form>

                            @endif

                        </div>

                    @else

                        {{-- New Session --}}
                        <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">

                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-orange-100 text-xl">
                                    🍽️
                                </span>

                                <div>
                                    <h3 class="font-bold text-slate-900">
                                        Start Your Dining Session
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        Enter your details to begin ordering.
                                    </p>
                                </div>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('frontend.qr.start', ['qrToken' => request()->route('qrToken')]) }}"
                                class="mt-6 space-y-5"
                            >
                                @csrf

                                <div>
                                    <label for="customer_name" class="mb-2 block text-sm font-semibold text-slate-700">
                                        Customer Name
                                        <span class="font-normal text-slate-400">(Optional)</span>
                                    </label>

                                    <input
                                        id="customer_name"
                                        type="text"
                                        name="customer_name"
                                        value="{{ old('customer_name') }}"
                                        maxlength="150"
                                        placeholder="Enter your name"
                                        autocomplete="name"
                                        class="w-full rounded-xl border-slate-300 px-4 py-3 focus:border-orange-500 focus:ring-orange-500"
                                    >

                                    @error('customer_name')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="customer_phone" class="mb-2 block text-sm font-semibold text-slate-700">
                                        Phone Number
                                        <span class="font-normal text-slate-400">(Optional)</span>
                                    </label>

                                    <input
                                        id="customer_phone"
                                        type="tel"
                                        name="customer_phone"
                                        value="{{ old('customer_phone') }}"
                                        maxlength="30"
                                        placeholder="Enter your phone number"
                                        autocomplete="tel"
                                        class="w-full rounded-xl border-slate-300 px-4 py-3 focus:border-orange-500 focus:ring-orange-500"
                                    >

                                    @error('customer_phone')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="guest_count" class="mb-2 block text-sm font-semibold text-slate-700">
                                        Number of Guests
                                    </label>

                                    <input
                                        id="guest_count"
                                        type="number"
                                        name="guest_count"
                                        value="{{ old('guest_count', 1) }}"
                                        min="1"
                                        max="{{ min($table->capacity, 100) }}"
                                        required
                                        class="w-full rounded-xl border-slate-300 px-4 py-3 focus:border-orange-500 focus:ring-orange-500"
                                    >

                                    <p class="mt-1 text-xs text-slate-500">
                                        Maximum capacity: {{ $table->capacity }} guests.
                                    </p>

                                    @error('guest_count')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button
                                    type="submit"
                                    class="w-full rounded-xl bg-orange-600 px-5 py-4 font-bold text-white shadow-sm transition hover:bg-orange-700 focus:outline-none focus:ring-4 focus:ring-orange-200"
                                >
                                    Start Table Session →
                                </button>

                            </form>

                        </div>

                    @endif

                </section>

                {{-- Ordering Instructions --}}
                <section class="rounded-2xl bg-slate-50 p-5">

                    <h3 class="font-bold text-slate-900">
                        How to Order
                    </h3>

                    <div class="mt-4 space-y-4">

                        <div class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-orange-100 text-sm font-bold text-orange-700">
                                1
                            </span>
                            <p class="text-sm leading-6 text-slate-600">
                                Start or join your table session.
                            </p>
                        </div>

                        <div class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-orange-100 text-sm font-bold text-orange-700">
                                2
                            </span>
                            <p class="text-sm leading-6 text-slate-600">
                                Browse the menu and choose your favorite food and drinks.
                            </p>
                        </div>

                        <div class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-orange-100 text-sm font-bold text-orange-700">
                                3
                            </span>
                            <p class="text-sm leading-6 text-slate-600">
                                Review your cart and submit your order.
                            </p>
                        </div>

                    </div>

                </section>

            </div>

        </div>

        <p class="mt-6 text-center text-xs text-slate-400">
            Thank you for choosing {{ $restaurant->name }}.
            We hope you enjoy your meal!
        </p>

    </div>

</div>

@endsection