
@extends('layouts.backend.app')

@section('title', 'Payment Management')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Payment Management</h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage and review payments across your accessible branches.
            </p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('admin.payments.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Payment number or order number..."
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Branch
                </label>
                <select
                    name="branch_id"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All branches</option>
                    @foreach($branches as $branch)
                        <option
                            value="{{ $branch->id }}"
                            @selected(request('branch_id') == $branch->id)
                        >
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Payment Status
                </label>
                <select
                    name="status"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All statuses</option>
                    @foreach([
                        'pending',
                        'processing',
                        'paid',
                        'failed',
                        'cancelled',
                        'partially_refunded',
                        'refunded'
                    ] as $status)
                        <option
                            value="{{ $status }}"
                            @selected(request('status') === $status)
                        >
                            {{ ucfirst(str_replace('_', ' ', $status)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Payment Method
                </label>
                <select
                    name="payment_method"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All methods</option>
                    @foreach([
                        'cash',
                        'aba_khqr',
                        'card',
                        'bank_transfer',
                        'other'
                    ] as $method)
                        <option
                            value="{{ $method }}"
                            @selected(request('payment_method') === $method)
                        >
                            {{ strtoupper(str_replace('_', ' ', $method)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Date From
                </label>
                <input
                    type="date"
                    name="date_from"
                    value="{{ request('date_from') }}"
                    class="w-full rounded-lg border-gray-300 text-sm"
                >
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Date To
                </label>
                <input
                    type="date"
                    name="date_to"
                    value="{{ request('date_to') }}"
                    class="w-full rounded-lg border-gray-300 text-sm"
                >
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Filter
                </button>

                <a
                    href="{{ route('admin.payments.index') }}"
                    class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Payments table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Payment
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Order
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Method
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Amount
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Paid
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Status
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Action
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse($payments as $payment)
                        <tr class="hover:bg-gray-50">

                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="font-semibold text-gray-900">
                                    {{ $payment->payment_number }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $payment->created_at?->format('d M Y, h:i A') }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <a
                                    href="{{ route('admin.orders.show', $payment->order_id) }}"
                                    class="font-medium text-indigo-600 hover:text-indigo-800"
                                >
                                    {{ $payment->order?->order_number ?? 'N/A' }}
                                </a>
                                <div class="text-xs text-gray-500">
                                    {{ $payment->order?->branch?->name ?? 'N/A' }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                {{ strtoupper(str_replace('_', ' ', $payment->payment_method)) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-gray-900">
                                {{ number_format((float) $payment->amount, 2) }}
                                {{ $payment->currency }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                {{ number_format((float) $payment->paid_amount, 2) }}
                                {{ $payment->currency }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @php
                                    $statusClasses = match ($payment->status) {
                                        'paid' => 'bg-green-100 text-green-700',
                                        'pending' => 'bg-yellow-100 text-yellow-700',
                                        'processing' => 'bg-blue-100 text-blue-700',
                                        'failed' => 'bg-red-100 text-red-700',
                                        'cancelled' => 'bg-gray-100 text-gray-700',
                                        'partially_refunded' => 'bg-orange-100 text-orange-700',
                                        'refunded' => 'bg-purple-100 text-purple-700',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp

                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">
                                    {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <a
                                    href="{{ route('admin.payments.show', $payment->id) }}"
                                    class="text-sm font-semibold text-indigo-600 hover:text-indigo-800"
                                >
                                    View
                                </a>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <div class="text-sm font-semibold text-gray-700">
                                    No payments found
                                </div>
                                <p class="mt-1 text-sm text-gray-500">
                                    Payments will appear here after orders receive payments.
                                </p>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        <div class="border-t border-gray-200 px-5 py-4">
            {{ $payments->links() }}
        </div>
    </div>

</div>
@endsection
