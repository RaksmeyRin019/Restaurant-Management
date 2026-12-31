@extends('layouts.backend.app')

@section('title', 'Dashboard')
@section('page-heading', 'Dashboard')

@section('content')

<div class="space-y-7 p-5 sm:p-8">

    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">

        <div>
            <p class="text-sm text-slate-400">
                Overview / Dashboard
            </p>

            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                Welcome back, {{ auth()->user()->name }}!
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Here's your restaurant's performance overview.
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
            <p class="text-xs text-slate-400">Today</p>
            <p class="mt-1 text-sm font-semibold text-slate-800">
                {{ now()->format('d M Y') }}
            </p>
        </div>

    </div>

    {{-- Statistics --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">

        {{-- Orders --}}
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">

            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Total Orders
                </p>

                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-xl text-blue-600">
                    ▤
                </span>
            </div>

            <h2 class="mt-5 text-3xl font-bold text-slate-900">
                {{ number_format($totalOrders) }}
            </h2>

            <p class="mt-2 text-xs text-slate-400">
                {{ number_format($todayOrders) }} orders today
            </p>

        </div>

        {{-- Products --}}
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">

            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Total Products
                </p>

                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-xl text-violet-600">
                    ◈
                </span>
            </div>

            <h2 class="mt-5 text-3xl font-bold text-slate-900">
                {{ number_format($totalProducts) }}
            </h2>

            <p class="mt-2 text-xs text-slate-400">
                Products in your catalog
            </p>

        </div>

        {{-- Tables --}}
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">

            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Restaurant Tables
                </p>

                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-xl text-amber-600">
                    ▦
                </span>
            </div>

            <h2 class="mt-5 text-3xl font-bold text-slate-900">
                {{ number_format($totalTables) }}
            </h2>

            <p class="mt-2 text-xs text-slate-400">
                {{ number_format($activeTables) }} active tables
            </p>

        </div>

        {{-- Today's orders --}}
        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">

            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Today's Orders
                </p>

                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-600">
                    ↗
                </span>
            </div>

            <h2 class="mt-5 text-3xl font-bold text-slate-900">
                {{ number_format($todayOrders) }}
            </h2>

            <p class="mt-2 text-xs text-slate-400">
                Orders created today
            </p>

        </div>

    </div>

    {{-- Revenue --}}
    <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">

        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">

            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    Verified Revenue
                </h2>

                <p class="mt-1 text-sm text-slate-400">
                    Revenue from verified payments
                </p>
            </div>

            <span class="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                Payment Overview
            </span>

        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2">

            <div class="rounded-xl bg-slate-50 p-5">
                <p class="text-sm font-medium text-slate-500">
                    USD Revenue
                </p>

                <h3 class="mt-3 text-2xl font-bold text-slate-900">
                    ${{ number_format((float) $usdRevenue, 2) }}
                </h3>
            </div>

            <div class="rounded-xl bg-slate-50 p-5">
                <p class="text-sm font-medium text-slate-500">
                    KHR Revenue
                </p>

                <h3 class="mt-3 text-2xl font-bold text-slate-900">
                    ៛{{ number_format((float) $khrRevenue, 0) }}
                </h3>
            </div>

        </div>

    </div>

    {{-- Recent orders --}}
    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">

        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center">

            <div>
                <h2 class="font-bold text-slate-900">
                    Recent Orders
                </h2>

                <p class="mt-1 text-xs text-slate-400">
                    Latest eight orders
                </p>
            </div>

        </div>

        @if($recentOrders->isNotEmpty())

            <div class="overflow-x-auto">

                <table class="w-full text-left text-sm">

                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-400">

                        <tr>
                            <th class="px-6 py-4">Order Number</th>
                            <th class="px-6 py-4">Customer</th>
                            <th class="px-6 py-4">Branch</th>
                            <th class="px-6 py-4">Total</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Date</th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        @foreach($recentOrders as $order)

                            <tr class="transition hover:bg-slate-50">

                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-800">
                                    {{ $order->order_number }}
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ $order->customer_name ?: 'Walk-in Customer' }}
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-slate-600">
                                    {{ $order->branch?->name ?? '-' }}
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-slate-800">
                                    @if($order->currency === 'KHR')
                                        ៛{{ number_format((float) $order->grand_total, 0) }}
                                    @else
                                        ${{ number_format((float) $order->grand_total, 2) }}
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-6 py-4">

                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>

                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-slate-500">
                                    {{ $order->ordered_at?->format('d M Y H:i') ?? '-' }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="px-6 py-16 text-center">

                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-50 text-2xl">
                    ▤
                </div>

                <h3 class="mt-4 font-semibold text-slate-800">
                    No orders yet
                </h3>

                <p class="mt-2 text-sm text-slate-400">
                    Customer orders will appear here.
                </p>

            </div>

        @endif

    </div>

</div>

@endsection
