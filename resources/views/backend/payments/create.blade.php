@extends('layouts.backend.app')

@section('title', 'Create Payment')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-800">Create Payment</h1>
        <p class="mt-1 text-sm text-gray-500">
            Record a payment for order {{ $order->order_number }}.
        </p>
    </div>

    {{-- Order summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Order Total</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">
                {{ number_format((float) $summary['grand_total'], 2) }}
                {{ $summary['currency'] }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Net Paid</p>
            <p class="mt-2 text-2xl font-bold text-green-600">
                {{ number_format((float) $summary['net_paid'], 2) }}
                {{ $summary['currency'] }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Remaining Balance</p>
            <p class="mt-2 text-2xl font-bold text-indigo-600"
               id="remaining-balance">
                {{ number_format((float) $summary['remaining_balance'], 2) }}
                {{ $summary['currency'] }}
            </p>
        </div>

    </div>

    {{-- Payment form --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        <form id="payment-form"
              method="POST"
              action="{{ route('admin.orders.payments.store', $order->id) }}"
              class="space-y-6">

            @csrf

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Payment Method
                </label>

                <select
                    name="payment_method"
                    id="payment_method"
                    required
                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="aba_khqr">ABA KHQR</option>
                    <option value="card">Card</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="other">Other</option>
                </select>

                @error('payment_method')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Payment Amount
                </label>

                <input
                    type="number"
                    name="amount"
                    id="payment-amount"
                    min="0.0001"
                    max="{{ $summary['remaining_balance'] }}"
                    step="0.0001"
                    value="{{ old('amount', $summary['remaining_balance']) }}"
                    required
                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                >

                @error('amount')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <p class="mt-1 text-xs text-gray-500">
                    Maximum available balance:
                    {{ number_format((float) $summary['remaining_balance'], 4) }}
                    {{ $summary['currency'] }}
                </p>
            </div>

            <input
                type="hidden"
                name="currency"
                value="{{ $summary['currency'] }}"
            >

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Payment Provider
                </label>

                <input
                    type="text"
                    name="provider"
                    id="provider"
                    value="{{ old('provider', 'ABA PayWay') }}"
                    maxlength="100"
                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Description
                </label>

                <textarea
                    name="payment_description"
                    rows="3"
                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    placeholder="Payment description..."
                >{{ old('payment_description') }}</textarea>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Notes
                </label>

                <textarea
                    name="notes"
                    rows="3"
                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    placeholder="Additional notes..."
                >{{ old('notes') }}</textarea>
            </div>

            <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">

                <a href="{{ route('admin.orders.show', $order->id) }}"
                   class="rounded-lg border border-gray-300 px-5 py-3 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>

                <button
                    type="submit"
                    class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Create Payment
                </button>

            </div>

        </form>
    </div>

    {{-- Existing payments --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-lg font-bold text-gray-800">
                Existing Payments
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Payment Number
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Method
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Amount
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Action
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">

                    @forelse($payments as $payment)
                        <tr>
                            <td class="px-5 py-4 text-sm font-semibold text-gray-900">
                                {{ $payment->payment_number }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-700">
                                {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}
                            </td>

                            <td class="px-5 py-4 text-sm font-semibold text-gray-900">
                                {{ number_format((float) $payment->amount, 2) }}
                                {{ $payment->currency }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-700">
                                {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.payments.show', $payment->id) }}"
                                   class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-gray-500">
                                No payments recorded yet.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
