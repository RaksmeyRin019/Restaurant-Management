@extends('layouts.backend.app')

@section('title', 'Record Cash Payment')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-800">Record Cash Payment</h1>
        <p class="mt-1 text-sm text-gray-500">
            Order {{ $order->order_number }}
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Order Total</p>
            <p class="mt-2 text-xl font-bold text-gray-900">
                {{ number_format((float) $summary['grand_total'], 2) }}
                {{ $summary['currency'] }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Net Paid</p>
            <p class="mt-2 text-xl font-bold text-green-600">
                {{ number_format((float) $summary['net_paid'], 2) }}
                {{ $summary['currency'] }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Remaining Balance</p>
            <p class="mt-2 text-xl font-bold text-indigo-600">
                {{ number_format((float) $summary['remaining_balance'], 2) }}
                {{ $summary['currency'] }}
            </p>
        </div>

    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        <form method="POST"
              action="{{ route('admin.orders.payments.cash', $order->id) }}"
              class="space-y-5">

            @csrf

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Cash Amount ({{ $summary['currency'] }})
                </label>

                <input
                    type="number"
                    name="amount"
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
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">
                    Notes
                </label>

                <textarea
                    name="notes"
                    rows="4"
                    class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    placeholder="Cash payment notes..."
                >{{ old('notes') }}</textarea>

                @error('notes')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">

                <a href="{{ route('admin.orders.show', $order->id) }}"
                   class="rounded-lg border border-gray-300 px-5 py-3 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>

                <button
                    type="submit"
                    class="rounded-lg bg-green-600 px-6 py-3 text-sm font-semibold text-white hover:bg-green-700"
                >
                    Confirm Cash Payment
                </button>

            </div>

        </form>
    </div>

</div>
@endsection
