@extends('layouts.backend.app')

@section('title', 'Order Details')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-800">
                    Order {{ $order->order_number }}
                </h1>

                @php
                    $statusClasses = [
                        'draft' => 'bg-slate-100 text-slate-700',
                        'pending' => 'bg-amber-100 text-amber-700',
                        'preparing' => 'bg-blue-100 text-blue-700',
                        'ready' => 'bg-emerald-100 text-emerald-700',
                        'completed' => 'bg-green-100 text-green-700',
                        'cancelled' => 'bg-red-100 text-red-700',
                    ];
                @endphp

                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses[$order->status] ?? 'bg-slate-100 text-slate-600' }}">
                    {{ ucfirst($order->status) }}
                </span>
            </div>

            <p class="mt-1 text-sm text-slate-500">
                Created {{ $order->ordered_at?->format('d M Y, h:i A') }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.orders.index') }}"
               class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Back
            </a>

            @can('update', $order)
                <a href="{{ route('admin.orders.edit', $order->id) }}"
                   class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                    Edit Draft
                </a>
            @endcan
        </div>
    </div>

    {{-- Order Information --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800">Order Information</h2>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Branch</dt>
                    <dd class="text-right font-medium text-slate-800">
                        {{ $order->branch?->name ?? '-' }}
                    </dd>
                </div>

                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Order Type</dt>
                    <dd class="font-medium text-slate-800">
                        {{ ucfirst(str_replace('_', ' ', $order->order_type)) }}
                    </dd>
                </div>

                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Order Source</dt>
                    <dd class="font-medium text-slate-800">
                        {{ strtoupper($order->order_source) }}
                    </dd>
                </div>

                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Currency</dt>
                    <dd class="font-medium text-slate-800">
                        {{ $order->currency }}
                    </dd>
                </div>

                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Created By</dt>
                    <dd class="font-medium text-slate-800">
                        {{ $order->creator?->name ?? '-' }}
                    </dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800">Customer Information</h2>

            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="text-slate-500">Customer Name</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ $order->customer_name ?: 'Walk-in Customer' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-slate-500">Phone Number</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ $order->customer_phone ?: '-' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-slate-500">Table</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ $order->restaurantTable?->table_number ?? '-' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-slate-500">Table Session</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ $order->tableSession?->session_number ?? '-' }}
                    </dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800">Order Summary</h2>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Subtotal</dt>
                    <dd class="font-medium text-slate-800">
                        {{ number_format((float) $order->subtotal, 2) }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-slate-500">Discount</dt>
                    <dd class="font-medium text-red-600">
                        -{{ number_format((float) $order->discount_amount, 2) }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-slate-500">Tax</dt>
                    <dd class="font-medium text-slate-800">
                        {{ number_format((float) $order->tax_amount, 2) }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-slate-500">Service Charge</dt>
                    <dd class="font-medium text-slate-800">
                        {{ number_format((float) $order->service_charge, 2) }}
                    </dd>
                </div>

                <div class="border-t border-slate-200 pt-3">
                    <div class="flex justify-between">
                        <dt class="font-bold text-slate-800">Grand Total</dt>
                        <dd class="text-lg font-bold text-emerald-700">
                            {{ number_format((float) $order->grand_total, 2) }}
                            {{ $order->currency }}
                        </dd>
                    </div>
                </div>
            </dl>
        </div>

    </div>

    {{-- Multi-Payment Refund --}}
    @php
        $refundablePayments = $payments->filter(function ($payment) {
            return $payment->is_verified
                && in_array($payment->status, ['paid', 'partially_refunded'], true)
                && (float) $payment->paid_amount > (float) $payment->refunded_amount
                && \Illuminate\Support\Facades\Gate::allows('refund', $payment);
        });
    @endphp

    @if($refundablePayments->isNotEmpty())
        <div class="mt-6 rounded-2xl border border-orange-200 bg-orange-50/40 p-5">
            <div class="mb-4">
                <h3 class="font-semibold text-orange-900">
                    Refund Multiple Payments
                </h3>

                <p class="mt-1 text-sm text-slate-600">
                    Select the payments to refund. Each selected payment requires
                    an amount and a reason.
                </p>
            </div>

            <form method="POST"
                action="{{ route('admin.orders.payments.refund.store', $order->id) }}"
                class="space-y-5"
                onsubmit="return confirm('Are you sure you want to record these refunds?');">
                @csrf

                @foreach($refundablePayments as $index => $payment)
                    @php
                        $remainingRefundable = max(
                            0,
                            (float) $payment->paid_amount - (float) $payment->refunded_amount
                        );
                    @endphp

                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-semibold text-slate-800">
                                    {{ $payment->payment_number }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}
                                    · {{ $payment->currency }}
                                </p>
                            </div>

                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium text-slate-700">
                                    Paid Amount
                                </label>

                                <p class="mt-1 font-semibold text-slate-800">
                                    {{ number_format((float) $payment->paid_amount, 4) }}
                                    {{ $payment->currency }}
                                </p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700">
                                    Remaining Refundable
                                </label>

                                <p class="mt-1 font-semibold text-orange-700">
                                    {{ number_format($remainingRefundable, 4) }}
                                    {{ $payment->currency }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">
                                    Refund Amount
                                </label>

                                <input
                                    type="number"
                                    name="refunds[{{ $index }}][amount]"
                                    min="0.0001"
                                    max="{{ number_format($remainingRefundable, 4, '.', '') }}"
                                    step="0.0001"
                                    value="{{ old('refunds.' . $index . '.amount') }}"
                                    placeholder="Enter refund amount"
                                    required
                                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-orange-500 focus:ring-orange-500"
                                >

                                <input
                                    type="hidden"
                                    name="refunds[{{ $index }}][payment_id]"
                                    value="{{ $payment->id }}"
                                >
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">
                                    Refund Reason
                                </label>

                                <textarea
                                    name="refunds[{{ $index }}][reason]"
                                    rows="2"
                                    minlength="3"
                                    maxlength="1000"
                                    required
                                    placeholder="Enter refund reason..."
                                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-orange-500 focus:ring-orange-500"
                                >{{ old('refunds.' . $index . '.reason') }}</textarea>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="rounded-xl border border-orange-200 bg-orange-50 p-4">
                    <p class="text-sm font-semibold text-orange-900">
                        Important: Internal Refund Record
                    </p>

                    <p class="mt-1 text-sm text-orange-800">
                        This records refunds in the restaurant system and updates
                        payment balances. It does not automatically transfer money
                        back through ABA or another payment provider.
                    </p>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        class="rounded-xl bg-orange-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-orange-700"
                    >
                        <i class="fas fa-undo-alt mr-2"></i>
                        Submit Refunds
                    </button>
                </div>
            </form>
        </div>
    @endif


    {{-- Payment Summary --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-slate-800">Payment Summary</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Payment status and transaction history for this order.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if(!in_array($order->status, ['draft', 'cancelled']))
                    @can('create', \App\Models\Payment::class)
                        @if(($paymentSummary['remaining_balance'] ?? 0) > 0)
                            <a href="{{ route('admin.orders.payments.create', $order->id) }}"
                            class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                                Add Payment
                            </a>
                        @endif
                    @endcan

                    @can('recordCash', \App\Models\Payment::class)
                        @if(($paymentSummary['remaining_balance'] ?? 0) > 0)
                            <a href="{{ route('admin.orders.payments.cash.create', $order->id) }}"
                            class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                                Record Cash
                            </a>
                        @endif
                    @endcan
                @endif
            </div>
        </div>

        @php
            $paymentStatusClasses = [
                'unpaid' => 'bg-red-100 text-red-700',
                'partially_paid' => 'bg-amber-100 text-amber-700',
                'paid' => 'bg-emerald-100 text-emerald-700',
                'partially_refunded' => 'bg-orange-100 text-orange-700',
                'refunded' => 'bg-slate-100 text-slate-700',
            ];
        @endphp

        <div class="p-5">
            <div class="mb-5 flex flex-wrap items-center gap-3">
                <span class="text-sm text-slate-500">Payment Status:</span>

                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $paymentStatusClasses[$order->payment_status] ?? 'bg-slate-100 text-slate-700' }}">
                    {{ ucfirst(str_replace('_', ' ', $order->payment_status ?? 'unpaid')) }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Grand Total</p>
                    <p class="mt-2 text-xl font-bold text-slate-800">
                        {{ number_format((float) ($paymentSummary['grand_total'] ?? $order->grand_total), 2) }}
                        {{ $order->currency }}
                    </p>
                </div>

                <div class="rounded-xl bg-emerald-50 p-4">
                    <p class="text-sm text-emerald-700">Total Paid</p>
                    <p class="mt-2 text-xl font-bold text-emerald-800">
                        {{ number_format((float) ($paymentSummary['total_paid'] ?? 0), 2) }}
                        {{ $order->currency }}
                    </p>
                </div>

                <div class="rounded-xl bg-orange-50 p-4">
                    <p class="text-sm text-orange-700">Total Refunded</p>
                    <p class="mt-2 text-xl font-bold text-orange-800">
                        {{ number_format((float) ($paymentSummary['total_refunded'] ?? 0), 2) }}
                        {{ $order->currency }}
                    </p>
                </div>

                <div class="rounded-xl bg-blue-50 p-4">
                    <p class="text-sm text-blue-700">Remaining Balance</p>
                    <p class="mt-2 text-xl font-bold text-blue-800">
                        {{ number_format((float) ($paymentSummary['remaining_balance'] ?? $order->grand_total), 2) }}
                        {{ $order->currency }}
                    </p>
                </div>
            </div>

            {{-- Payment History --}}
            <div class="mt-6">
                <h3 class="mb-3 font-semibold text-slate-800">Payment History</h3>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Payment Number</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Method</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Amount</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Date</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($payments as $payment)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">
                                        {{ $payment->payment_number }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                        {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                            {{ $payment->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($payment->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                            {{ ucfirst($payment->status) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-slate-800">
                                        {{ number_format((float) $payment->amount, 2) }}
                                        {{ $payment->currency }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-slate-500">
                                        {{ $payment->created_at?->format('d M Y, h:i A') ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a href="{{ route('admin.payments.show', $payment->id) }}"
                                        class="font-semibold text-blue-600 hover:text-blue-800">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                        No payments recorded for this order yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>


    {{-- Payment Information --}}
    @can('viewAny', \App\Models\Payment::class)
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-semibold text-slate-800">
                        Payment Information
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Payment status, balance and transaction history.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    @can('create', \App\Models\Payment::class)
                        @if($paymentSummary['remaining_balance'] > 0 && !in_array($order->status, ['draft', 'cancelled']))
                            <a href="{{ route('admin.orders.payments.create', $order->id) }}"
                               class="rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                                Add Payment
                            </a>
                        @endif
                    @endcan

                    @can('recordCash', \App\Models\Payment::class)
                        @if($paymentSummary['remaining_balance'] > 0 && !in_array($order->status, ['draft', 'cancelled']))
                            <a href="{{ route('admin.orders.payments.cash.create', $order->id) }}"
                               class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                                Record Cash Payment
                            </a>
                        @endif
                    @endcan
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4">

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Payment Status</p>
                    <p class="mt-2 font-semibold text-slate-800">
                        {{ ucfirst(str_replace('_', ' ', $order->payment_status ?? 'unpaid')) }}
                    </p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Total Paid</p>
                    <p class="mt-2 font-semibold text-emerald-700">
                        {{ number_format((float) $paymentSummary['total_paid'], 2) }}
                        {{ $order->currency }}
                    </p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Total Refunded</p>
                    <p class="mt-2 font-semibold text-red-600">
                        {{ number_format((float) $paymentSummary['total_refunded'], 2) }}
                        {{ $order->currency }}
                    </p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-500">Remaining Balance</p>
                    <p class="mt-2 font-semibold text-slate-800">
                        {{ number_format((float) $paymentSummary['remaining_balance'], 2) }}
                        {{ $order->currency }}
                    </p>
                </div>

            </div>

            <div class="border-t border-slate-200 p-5">
                <h3 class="mb-4 font-semibold text-slate-800">
                    Payment History
                </h3>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                    Payment Number
                                </th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                    Method
                                </th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">
                                    Amount
                                </th>
                                <th class="px-4 py-3 text-center font-semibold text-slate-600">
                                    Status
                                </th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                    Date
                                </th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($payments as $payment)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">
                                        {{ $payment->payment_number }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                        {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-slate-800">
                                        {{ number_format((float) $payment->amount, 2) }}
                                        {{ $payment->currency }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @php
                                            $paymentStatusClasses = [
                                                'pending' => 'bg-amber-100 text-amber-700',
                                                'processing' => 'bg-blue-100 text-blue-700',
                                                'paid' => 'bg-emerald-100 text-emerald-700',
                                                'failed' => 'bg-red-100 text-red-700',
                                                'cancelled' => 'bg-slate-100 text-slate-600',
                                                'partially_refunded' => 'bg-orange-100 text-orange-700',
                                                'refunded' => 'bg-purple-100 text-purple-700',
                                            ];
                                        @endphp

                                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $paymentStatusClasses[$payment->status] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-slate-500">
                                        {{ $payment->created_at?->format('d M Y, h:i A') ?? '-' }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a href="{{ route('admin.payments.show', $payment->id) }}"
                                           class="font-semibold text-blue-600 hover:text-blue-800">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                        No payment records found for this order.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    @endcan


    {{-- Order Items --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5">
            <h2 class="font-semibold text-slate-800">Order Items</h2>
            <p class="mt-1 text-sm text-slate-500">
                Product, variation and add-on price snapshots.
            </p>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($order->items as $item)
                <div class="p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-800">
                                {{ $item->product_name }}
                            </h3>

                            @if($item->variation_name)
                                <p class="mt-1 text-sm text-slate-500">
                                    Variation: {{ $item->variation_name }}
                                </p>
                            @endif

                            @if($item->product_sku)
                                <p class="mt-1 text-xs text-slate-400">
                                    SKU: {{ $item->product_sku }}
                                </p>
                            @endif

                            <p class="mt-2 text-sm text-slate-600">
                                Quantity: {{ number_format((float) $item->quantity, 4) }}
                                × {{ number_format((float) $item->unit_price, 2) }}
                            </p>
                        </div>

                        <div class="text-left sm:text-right">
                            <p class="font-bold text-slate-800">
                                {{ number_format((float) $item->line_total, 2) }}
                                {{ $order->currency }}
                            </p>

                            <span class="mt-2 inline-block rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                {{ ucfirst($item->status) }}
                            </span>
                        </div>
                    </div>

                    {{-- Add-ons --}}
                    @if($item->addOns->isNotEmpty())
                        <div class="mt-4 rounded-xl bg-slate-50 p-4">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Add-ons
                            </p>

                            <div class="space-y-2">
                                @foreach($item->addOns as $addOn)
                                    <div class="flex justify-between gap-3 text-sm">
                                        <span class="text-slate-600">
                                            {{ $addOn->add_on_name }}
                                            × {{ number_format((float) $addOn->quantity, 4) }}
                                        </span>

                                        <span class="font-medium text-slate-700">
                                            {{ number_format((float) $addOn->total_price, 2) }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Kitchen Progress --}}
                    @if($item->kitchenItems->isNotEmpty())
                        <div class="mt-4">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Kitchen Progress
                            </p>

                            <div class="flex flex-wrap gap-2">
                                @foreach($item->kitchenItems as $kitchenItem)
                                    <span class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700">
                                        {{ ucfirst($kitchenItem->status) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($item->special_instructions)
                        <div class="mt-3 text-sm text-slate-600">
                            <span class="font-medium">Instructions:</span>
                            {{ $item->special_instructions }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-10 text-center text-sm text-slate-500">
                    No order items found.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Notes --}}
    @if($order->notes)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800">Order Notes</h2>
            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">
                {{ $order->notes }}
            </p>
        </div>
    @endif

    {{-- Submit to Kitchen --}}
    @if($order->status === 'draft')
        @can('submitToKitchen', $order)
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                <h2 class="font-semibold text-emerald-900">
                    Submit Order to Kitchen
                </h2>

                <p class="mt-1 text-sm text-emerald-800">
                    Inventory deductions will occur when the order is submitted.
                </p>

                <form method="POST"
                      action="{{ route('admin.orders.submit-to-kitchen', $order->id) }}"
                      class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                    @csrf

                    <div class="flex-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Inventory Warehouse
                        </label>

                        <select name="warehouse_id"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                            <option value="">Select warehouse</option>
                            @foreach(
                                \App\Models\Warehouse::query()
                                    ->where('branch_id', $order->branch_id)
                                    ->where('status', 'active')
                                    ->orderBy('name')
                                    ->get() as $warehouse
                            )
                                <option value="{{ $warehouse->id }}">
                                    {{ $warehouse->name }}
                                    ({{ $warehouse->warehouse_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit"
                            onclick="return confirm('Submit this order to the kitchen? Inventory will be deducted.')"
                            class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                        Submit to Kitchen
                    </button>
                </form>
            </div>
        @endcan
    @endif

    {{-- Cancel Order --}}
    @if($order->status === 'pending')
        @can('cancel', $order)
            <div class="rounded-2xl border border-red-200 bg-red-50 p-5">
                <h2 class="font-semibold text-red-900">
                    Cancel Order
                </h2>

                <p class="mt-1 text-sm text-red-800">
                    Cancellation is allowed only before kitchen preparation begins.
                    Eligible inventory deductions will be reversed.
                </p>

                <form method="POST"
                      action="{{ route('admin.orders.cancel', $order->id) }}"
                      class="mt-4 space-y-3">
                    @csrf

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Cancellation Reason
                        </label>

                        <textarea name="reason"
                                  rows="3"
                                  maxlength="1000"
                                  placeholder="Enter cancellation reason..."
                                  class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm"></textarea>
                    </div>

                    <button type="submit"
                            onclick="return confirm('Are you sure you want to cancel this order?')"
                            class="rounded-xl bg-red-600 px-5 py-3 text-sm font-semibold text-white hover:bg-red-700">
                        Cancel Order
                    </button>
                </form>
            </div>
        @endcan
    @endif

</div>
@endsection
