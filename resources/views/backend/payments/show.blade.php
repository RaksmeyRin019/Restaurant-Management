@extends('layouts.backend.app')

@section('title', 'Payment Details')

@section('content')
<div class="space-y-6">

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('info'))
        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
            {{ session('info') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Payment Details</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $payment->payment_number }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">

            {{-- Manual ABA Verification --}}
            @can('verify', \App\Models\Payment::class)
                @if(
                    $payment->payment_method === 'aba_khqr' &&
                    $payment->provider === 'aba_payway' &&
                    in_array($payment->status, ['pending', 'processing'])
                )
                    <form
                        action="{{ route('admin.payments.verify-aba', $payment->id) }}"
                        method="POST"
                        onsubmit="return confirm('Are you sure you want to verify this ABA KHQR payment?')"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                        >
                            <i class="fas fa-sync-alt"></i>
                            Verify ABA Payment
                        </button>
                    </form>

                    @if(
                        $payment->payment_method === 'aba_khqr' &&
                        $payment->provider === 'aba_payway' &&
                        in_array($payment->status, ['pending', 'processing'], true)
                    )
                        <form
                            action="{{ route('admin.payments.close-aba', $payment->id) }}"
                            method="POST"
                            onsubmit="return confirm('Are you sure you want to close this ABA payment? The customer may no longer be able to pay using this QR code.');"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700"
                            >
                                <i class="fas fa-times-circle"></i>
                                Close ABA Payment
                            </button>
                        </form>
                    @endif
                @endif
            @endcan

            {{-- Record Refund --}}
            @can('refund', $payment)
                @if(
                    $payment->is_verified &&
                    in_array($payment->status, ['paid', 'partially_refunded'], true) &&
                    (float) $payment->paid_amount > (float) $payment->refunded_amount
                )
                    <a
                        href="{{ route('admin.payments.refund', $payment->id) }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-700"
                    >
                        <i class="fas fa-undo-alt"></i>
                        Record Refund
                    </a>
                @endif
            @endcan

            <a href="{{ route('admin.payments.index') }}"
               class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Back to Payments
            </a>

        </div>
    </div>

    {{-- Payment summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Payment Amount</p>
            <h2 class="mt-2 text-2xl font-bold text-gray-900">
                {{ number_format((float) $payment->amount, 2) }}
                <span class="text-sm">{{ $payment->currency }}</span>
            </h2>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Paid Amount</p>
            <h2 class="mt-2 text-2xl font-bold text-green-600">
                {{ number_format((float) $payment->paid_amount, 2) }}
                <span class="text-sm">{{ $payment->currency }}</span>
            </h2>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Refunded Amount</p>
            <h2 class="mt-2 text-2xl font-bold text-orange-600">
                {{ number_format((float) $payment->refunded_amount, 2) }}
                <span class="text-sm">{{ $payment->currency }}</span>
            </h2>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Payment Status</p>

            @php
                $statusClasses = match ($payment->status) {
                    'paid' => 'bg-green-100 text-green-700',
                    'pending' => 'bg-yellow-100 text-yellow-700',
                    'processing' => 'bg-blue-100 text-blue-700',
                    'failed' => 'bg-red-100 text-red-700',
                    'cancelled' => 'bg-gray-100 text-gray-700',
                    'partially_refunded' => 'bg-orange-100 text-orange-700',
                    'refunded' => 'bg-purple-100 text-purple-700',
                    'expired' => 'bg-gray-200 text-gray-700',
                    'cancelled' => 'bg-gray-100 text-gray-700',
                    default => 'bg-gray-100 text-gray-700',
                };
            @endphp

            <span class="mt-3 inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $statusClasses }}">
                {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
            </span>
        </div>

    </div>

    {{-- ABA KHQR Payment --}}
    @if(
        $payment->payment_method === 'aba_khqr' &&
        $payment->provider === 'aba_payway'
    )
        <div class="overflow-hidden rounded-xl border border-indigo-200 bg-white shadow-sm">

            <div class="border-b border-indigo-100 bg-indigo-50 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <i class="fas fa-qrcode text-lg"></i>
                    </div>

                    <div>
                        <h2 class="text-lg font-bold text-gray-800">
                            ABA KHQR Payment
                        </h2>
                        <p class="text-sm text-gray-500">
                            Scan the QR code using a supported banking application.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">

                {{-- QR Code --}}
                <div class="flex flex-col items-center justify-center">

                    @if($qrCodeDataUri)
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <img
                                src="{{ $qrCodeDataUri }}"
                                alt="ABA KHQR Payment QR Code"
                                class="h-64 w-64 object-contain"
                            />
                        </div>

                        <p class="mt-3 text-center text-sm font-semibold text-gray-700">
                            Scan to Pay
                        </p>
                    @else
                        <div class="flex h-64 w-64 flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 p-6 text-center">
                            <i class="fas fa-qrcode text-5xl text-gray-300"></i>

                            <p class="mt-4 text-sm font-semibold text-gray-700">
                                QR Code Not Available
                            </p>

                            <p class="mt-2 text-xs text-gray-500">
                                Waiting for ABA PayWay QR response.
                            </p>
                        </div>
                    @endif

                </div>

                {{-- Payment information --}}
                <div class="flex flex-col justify-center space-y-5">

                    <div>
                        <p class="text-sm text-gray-500">
                            Payment Amount
                        </p>

                        <h3 class="mt-1 text-3xl font-bold text-indigo-600">
                            {{ number_format((float) $payment->amount, 2) }}
                            <span class="text-base">
                                {{ $payment->currency }}
                            </span>
                        </h3>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            ABA Transaction Reference
                        </p>

                        <p class="mt-1 break-all font-semibold text-gray-900">
                            {{ $payment->transaction_reference ?? 'N/A' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">
                            Payment Status
                        </p>

                        <p class="mt-1 font-semibold
                            {{ $payment->status === 'paid'
                                ? 'text-green-600'
                                : 'text-yellow-600' }}">
                            {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                        </p>
                    </div>

                    {{-- ABA App Deep Link --}}
                    @if($abaDeepLink && filter_var($abaDeepLink, FILTER_VALIDATE_URL))
                        <a
                            href="{{ $abaDeepLink }}"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-red-700"
                        >
                            <i class="fas fa-mobile-alt"></i>
                            Open ABA Mobile
                        </a>
                    @endif

                    {{-- Checkout QR URL --}}
                    @if($checkoutQrUrl && filter_var($checkoutQrUrl, FILTER_VALIDATE_URL))
                        <a
                            href="{{ $checkoutQrUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-indigo-300 px-5 py-3 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50"
                        >
                            <i class="fas fa-external-link-alt"></i>
                            Open Payment Checkout
                        </a>
                    @endif

                </div>

            </div>
        </div>
    @endif

    {{-- Payment and order information --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        {{-- Payment Information --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-gray-800">
                Payment Information
            </h2>

            <dl class="space-y-4 text-sm">

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Payment Number</dt>
                    <dd class="font-semibold text-gray-900">
                        {{ $payment->payment_number }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Payment Method</dt>
                    <dd class="font-semibold text-gray-900">
                        {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Provider</dt>
                    <dd class="font-semibold text-gray-900">
                        {{ $payment->provider ?? 'N/A' }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Provider Transaction ID</dt>
                    <dd class="break-all text-right font-semibold text-gray-900">
                        {{ $payment->provider_transaction_id ?? 'N/A' }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Transaction Reference</dt>
                    <dd class="break-all text-right font-semibold text-gray-900">
                        {{ $payment->transaction_reference ?? 'N/A' }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Verified</dt>
                    <dd>
                        @if($payment->is_verified)
                            <span class="font-semibold text-green-600">Verified</span>
                        @else
                            <span class="font-semibold text-yellow-600">Not verified</span>
                        @endif
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Verified At</dt>
                    <dd class="font-semibold text-gray-900">
                        {{ $payment->verified_at?->format('d M Y, h:i A') ?? 'N/A' }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Paid At</dt>
                    <dd class="font-semibold text-gray-900">
                        {{ $payment->paid_at?->format('d M Y, h:i A') ?? 'N/A' }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Received By</dt>
                    <dd class="font-semibold text-gray-900">
                        {{ $payment->receiver?->name ?? 'N/A' }}
                    </dd>
                </div>

            </dl>

            @if($payment->payment_description)
                <div class="mt-5 border-t border-gray-100 pt-4">
                    <p class="text-sm font-semibold text-gray-700">
                        Description
                    </p>
                    <p class="mt-2 text-sm text-gray-600">
                        {{ $payment->payment_description }}
                    </p>
                </div>
            @endif

            @if($payment->notes)
                <div class="mt-4">
                    <p class="text-sm font-semibold text-gray-700">
                        Notes
                    </p>
                    <p class="mt-2 text-sm text-gray-600">
                        {{ $payment->notes }}
                    </p>
                </div>
            @endif
        </div>

        {{-- Order payment summary --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-bold text-gray-800">
                Associated Order
            </h2>

            <dl class="space-y-4 text-sm">

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Order Number</dt>
                    <dd>
                        <a href="{{ route('admin.orders.show', $order->id) }}"
                           class="font-semibold text-indigo-600 hover:text-indigo-800">
                            {{ $order->order_number }}
                        </a>
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Branch</dt>
                    <dd class="font-semibold text-gray-900">
                        {{ $order->branch?->name ?? 'N/A' }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Order Total</dt>
                    <dd class="font-semibold text-gray-900">
                        {{ number_format((float) $summary['grand_total'], 2) }}
                        {{ $summary['currency'] }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Total Paid</dt>
                    <dd class="font-semibold text-green-600">
                        {{ number_format((float) $summary['total_paid'], 2) }}
                        {{ $summary['currency'] }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Total Refunded</dt>
                    <dd class="font-semibold text-orange-600">
                        {{ number_format((float) $summary['total_refunded'], 2) }}
                        {{ $summary['currency'] }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4 border-t border-gray-100 pt-4">
                    <dt class="font-semibold text-gray-700">Net Paid</dt>
                    <dd class="font-bold text-gray-900">
                        {{ number_format((float) $summary['net_paid'], 2) }}
                        {{ $summary['currency'] }}
                    </dd>
                </div>

                <div class="flex justify-between gap-4">
                    <dt class="font-semibold text-gray-700">Remaining Balance</dt>
                    <dd class="text-lg font-bold text-indigo-600">
                        {{ number_format((float) $summary['remaining_balance'], 2) }}
                        {{ $summary['currency'] }}
                    </dd>
                </div>

            </dl>

            <a href="{{ route('admin.orders.show', $order->id) }}"
               class="mt-6 inline-flex w-full justify-center rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                View Order
            </a>
        </div>

    </div>

    {{-- Payment transaction history --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-lg font-bold text-gray-800">
                Payment Transaction History
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Provider
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Transaction ID
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Type
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Amount
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Initiated At
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">

                    @forelse($payment->transactions as $transaction)
                        <tr>
                            <td class="px-5 py-4 text-sm text-gray-700">
                                {{ $transaction->provider }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-700">
                                {{ $transaction->provider_transaction_id ?? 'N/A' }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-700">
                                {{ ucfirst($transaction->transaction_type) }}
                            </td>

                            <td class="px-5 py-4 text-sm font-semibold text-gray-900">
                                {{ number_format((float) $transaction->amount, 2) }}
                                {{ $transaction->currency }}
                            </td>

                            <td class="px-5 py-4 text-sm">
                                {{ ucfirst($transaction->status) }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-500">
                                {{ $transaction->initiated_at?->format('d M Y, h:i A') ?? 'N/A' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500">
                                No payment transactions recorded.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
