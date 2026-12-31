@extends('layouts.backend.app')

@section('title', 'Refund Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Refund Management
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                View and manage recorded payment refunds.
            </p>
        </div>

        <a href="{{ route('admin.payments.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
            <span>&larr;</span>
            Back to Payments
        </a>
    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-5 py-4">
            <h2 class="text-base font-semibold text-gray-800">
                Filter Refunds
            </h2>
        </div>

        <form method="GET"
              action="{{ route('admin.refunds.index') }}"
              class="p-5">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

                {{-- Branch --}}
                <div>
                    <label for="branch_id"
                           class="mb-1.5 block text-sm font-medium text-gray-700">
                        Branch
                    </label>

                    <select id="branch_id"
                            name="branch_id"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">All Branches</option>

                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}"
                                @selected(request('branch_id') == $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Date From --}}
                <div>
                    <label for="date_from"
                           class="mb-1.5 block text-sm font-medium text-gray-700">
                        Date From
                    </label>

                    <input type="date"
                           id="date_from"
                           name="date_from"
                           value="{{ request('date_from') }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>

                {{-- Date To --}}
                <div>
                    <label for="date_to"
                           class="mb-1.5 block text-sm font-medium text-gray-700">
                        Date To
                    </label>

                    <input type="date"
                           id="date_to"
                           name="date_to"
                           value="{{ request('date_to') }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>

                {{-- Search --}}
                <div>
                    <label for="search"
                           class="mb-1.5 block text-sm font-medium text-gray-700">
                        Search
                    </label>

                    <input type="text"
                           id="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Payment or order number"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-700 placeholder:text-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>

            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 transition">
                    Search
                </button>

                <a href="{{ route('admin.refunds.index') }}"
                   class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Refund History --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">
                    Refund History
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Recorded refund transaction history.
                </p>
            </div>

            <span class="text-sm text-gray-500">
                Total: {{ $refunds->total() }} records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            #
                        </th>
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Refund Reference
                        </th>
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Payment
                        </th>
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Order
                        </th>
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Branch
                        </th>
                        <th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Amount
                        </th>
                        <th class="min-w-48 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Reason
                        </th>
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Status
                        </th>
                        <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Date
                        </th>
                        <th class="whitespace-nowrap px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Action
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse($refunds as $refund)

                        @php
                            $payment = $refund->payment;
                            $order = $payment?->order;

                            $reason = data_get(
                                $refund->response_data,
                                'reason'
                            ) ?? $refund->provider_response_message ?? '-';

                            $status = strtolower($refund->status ?? 'pending');
                        @endphp

                        <tr class="hover:bg-gray-50 transition">

                            <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-500">
                                {{ $refunds->firstItem() + $loop->index }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
                                <span class="text-sm font-semibold text-gray-800">
                                    {{ $refund->transaction_reference ?? '-' }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                                {{ $payment?->payment_number ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                                {{ $order?->order_number ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                                {{ $order?->branch?->name ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                <span class="text-sm font-bold text-red-600">
                                    {{ $refund->currency }}
                                    {{ number_format((float) $refund->amount, 2) }}
                                </span>
                            </td>

                            <td class="max-w-xs px-4 py-4 text-sm text-gray-600">
                                {{ \Illuminate\Support\Str::limit($reason, 60) }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
                                @if(in_array($status, ['completed', 'success'], true))
                                    <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        {{ ucfirst($status) }}
                                    </span>
                                @elseif($status === 'failed')
                                    <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">
                                        Failed
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-yellow-100 px-2.5 py-1 text-xs font-semibold text-yellow-700">
                                        {{ ucfirst($status) }}
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-sm text-gray-500">
                                {{ $refund->completed_at?->format('d M Y H:i')
                                    ?? $refund->created_at?->format('d M Y H:i')
                                    ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-center">
                                @if($payment)
                                    <a href="{{ route('admin.payments.show', $payment->id) }}"
                                       class="inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100 transition">
                                        View Payment
                                    </a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="10" class="px-6 py-16 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center">
                                    <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-2xl">
                                        ↩
                                    </div>

                                    <h3 class="text-base font-semibold text-gray-800">
                                        No refund records found
                                    </h3>

                                    <p class="mt-1 text-sm text-gray-500">
                                        Refund transactions will appear here after they are recorded.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($refunds->hasPages())
            <div class="border-t border-gray-100 px-5 py-4">
                {{ $refunds->links() }}
            </div>
        @endif

    </div>

    {{-- Notice --}}
    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
        <div class="flex gap-3">
            <span class="text-lg text-blue-600">ⓘ</span>

            <div>
                <h3 class="text-sm font-semibold text-blue-800">
                    Refund Information
                </h3>

                <p class="mt-1 text-sm text-blue-700">
                    This page displays recorded refund transactions.
                    Recording an internal refund does not automatically
                    transfer money back to the customer's bank account.
                </p>
            </div>
        </div>
    </div>

</div>
@endsection