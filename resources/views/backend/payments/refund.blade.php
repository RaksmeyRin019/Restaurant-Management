@extends('layouts.backend.app')

@section('title', 'Record Payment Refund')

@section('content')
@php
    $paidAmount = (float) $paymentRecord->paid_amount;
    $refundedAmount = (float) $paymentRecord->refunded_amount;

    $remainingRefundable = max(
        0,
        $paidAmount - $refundedAmount
    );

    $currency = $paymentRecord->currency ?? $order->currency;
@endphp

<div class="mx-auto max-w-4xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                Record Payment Refund
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Record a full or partial refund for this payment.
            </p>
        </div>

        <a
            href="{{ route('admin.payments.show', $paymentRecord->id) }}"
            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50"
        >
            Back to Payment
        </a>
    </div>

    {{-- Payment Information --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-100 px-6 py-5">
            <h2 class="text-base font-bold text-slate-900">
                Payment Information
            </h2>
        </div>

        <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2 lg:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Payment Number
                </p>
                <p class="mt-2 font-semibold text-slate-900">
                    {{ $paymentRecord->payment_number }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Order Number
                </p>
                <p class="mt-2 font-semibold text-slate-900">
                    {{ $order->order_number }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Payment Method
                </p>
                <p class="mt-2 font-semibold text-slate-900">
                    {{ strtoupper(str_replace('_', ' ', $paymentRecord->payment_method)) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Payment Status
                </p>
                <p class="mt-2 font-semibold text-slate-900">
                    {{ ucfirst(str_replace('_', ' ', $paymentRecord->status)) }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                    Verified
                </p>
                <p class="mt-2 font-semibold {{ $paymentRecord->is_verified ? 'text-emerald-600' : 'text-red-600' }}">
                    {{ $paymentRecord->is_verified ? 'Verified' : 'Not Verified' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Refund Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">
                Total Paid
            </p>
            <p class="mt-2 text-xl font-bold text-slate-900">
                {{ number_format($paidAmount, 2) }}
                <span class="text-sm font-medium text-slate-500">{{ $currency }}</span>
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">
                Previously Refunded
            </p>
            <p class="mt-2 text-xl font-bold text-amber-600">
                {{ number_format($refundedAmount, 2) }}
                <span class="text-sm font-medium text-slate-500">{{ $currency }}</span>
            </p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm text-emerald-700">
                Remaining Refundable
            </p>
            <p class="mt-2 text-xl font-bold text-emerald-700">
                {{ number_format($remainingRefundable, 2) }}
                <span class="text-sm font-medium">{{ $currency }}</span>
            </p>
        </div>

    </div>

    {{-- Refund Form --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-100 px-6 py-5">
            <h2 class="text-base font-bold text-slate-900">
                Refund Details
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Enter the amount and reason for this refund.
            </p>
        </div>

        <form
            action="{{ route('admin.payments.refund.store', $paymentRecord->id) }}"
            method="POST"
            class="space-y-6 p-6"
        >
            @csrf

            <div>
                <label for="amount" class="mb-2 block text-sm font-semibold text-slate-700">
                    Refund Amount ({{ $currency }})
                </label>

                <input
                    type="number"
                    id="amount"
                    name="amount"
                    value="{{ old('amount') }}"
                    min="0.0001"
                    max="{{ number_format($remainingRefundable, 4, '.', '') }}"
                    step="0.0001"
                    required
                    @disabled($remainingRefundable <= 0)
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 disabled:bg-slate-100"
                    placeholder="Enter refund amount"
                >

                @error('amount')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <p class="mt-2 text-xs text-slate-500">
                    Maximum refundable amount:
                    {{ number_format($remainingRefundable, 4) }} {{ $currency }}
                </p>
            </div>

            <div>
                <label for="reason" class="mb-2 block text-sm font-semibold text-slate-700">
                    Refund Reason
                </label>

                <textarea
                    id="reason"
                    name="reason"
                    rows="4"
                    maxlength="1000"
                    required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                    placeholder="Explain why this payment is being refunded..."
                >{{ old('reason') }}</textarea>

                @error('reason')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Important Notice --}}
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <div class="flex gap-3">
                    <span class="text-lg">⚠️</span>
                    <div>
                        <p class="text-sm font-semibold text-amber-800">
                            Important Refund Notice
                        </p>
                        <p class="mt-1 text-sm text-amber-700">
                            This action records a refund in the restaurant payment records.
                            It does not automatically transfer money back through ABA PayWay,
                            a bank, or another payment provider.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">

                <a
                    href="{{ route('admin.payments.show', $paymentRecord->id) }}"
                    class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    @disabled($remainingRefundable <= 0)
                    onclick="return confirm('Are you sure you want to record this refund?');"
                    class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                >
                    Record Refund
                </button>

            </div>

        </form>
    </div>

</div>
@endsection