@extends('layouts.backend.app')

@section('title', 'Reports & Analytics')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Reports & Analytics</h1>
            <p class="text-sm text-gray-500 mt-1">
                Monitor sales, orders, payments, inventory and business activities.
            </p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <form method="GET" action="{{ route('admin.reports.index') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                <input type="date" name="start_date"
                       value="{{ $filters['start_date'] ?? '' }}"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                <input type="date" name="end_date"
                       value="{{ $filters['end_date'] ?? '' }}"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Branch</label>
                <select name="branch_id"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Accessible Branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected((string)($filters['branch_id'] ?? '') === (string)$branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Top Products</label>
                <select name="top_products_limit"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach([5, 10, 20, 50, 100] as $limit)
                        <option value="{{ $limit }}"
                            @selected((int)($filters['top_products_limit'] ?? 10) === $limit)>
                            Top {{ $limit }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg">
                    Apply Filters
                </button>

                <a href="{{ route('admin.reports.index') }}"
                   class="px-4 py-2.5 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50 text-sm">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Sales Summary --}}
    <section class="space-y-3">
        <h2 class="text-lg font-semibold text-gray-800">Sales Summary</h2>

        @forelse($reports['sales'] ?? [] as $row)
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-700">{{ $row->currency }}</h3>
                    <span class="text-xs text-gray-400">Completed Orders</span>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <p class="text-xs text-gray-500">Total Sales</p>
                        <p class="text-xl font-bold text-green-600">
                            {{ $row->currency }} {{ number_format((float)$row->total_sales, 2) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Total Orders</p>
                        <p class="text-xl font-bold text-gray-800">
                            {{ number_format((int)$row->total_orders) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Subtotal</p>
                        <p class="text-lg font-semibold text-gray-800">
                            {{ $row->currency }} {{ number_format((float)$row->subtotal, 2) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Discounts</p>
                        <p class="text-lg font-semibold text-red-600">
                            {{ $row->currency }} {{ number_format((float)$row->total_discount, 2) }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-4 pt-4 border-t border-gray-100">
                    <div>
                        <p class="text-xs text-gray-500">Tax</p>
                        <p class="font-medium text-gray-700">
                            {{ $row->currency }} {{ number_format((float)$row->total_tax, 2) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Service Charge</p>
                        <p class="font-medium text-gray-700">
                            {{ $row->currency }} {{ number_format((float)$row->total_service_charge, 2) }}
                        </p>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-gray-100 p-6 text-center text-gray-500">
                No sales data found for the selected filters.
            </div>
        @endforelse
    </section>

    {{-- Order Status --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Order Status Summary</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Currency</th>
                        <th class="px-4 py-3 text-right">Orders</th>
                        <th class="px-4 py-3 text-right">Order Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports['order_status'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2 py-1 rounded-full bg-gray-100 text-gray-700 text-xs font-medium">
                                    {{ ucfirst(str_replace('_', ' ', $row->status)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">{{ $row->currency }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((int)$row->total_orders) }}</td>
                            <td class="px-4 py-3 text-right font-medium">
                                {{ $row->currency }} {{ number_format((float)$row->total_amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                                No order data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Sales by Branch --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Sales by Branch</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3">Currency</th>
                        <th class="px-4 py-3 text-right">Orders</th>
                        <th class="px-4 py-3 text-right">Total Sales</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports['sales_by_branch'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $row->branch_name }}</td>
                            <td class="px-4 py-3">{{ $row->currency }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((int)$row->total_orders) }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-green-600">
                                {{ $row->currency }} {{ number_format((float)$row->total_sales, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                                No branch sales data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Top Products --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Top Selling Products</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">SKU</th>
                        <th class="px-4 py-3">Currency</th>
                        <th class="px-4 py-3 text-right">Orders</th>
                        <th class="px-4 py-3 text-right">Quantity</th>
                        <th class="px-4 py-3 text-right">Sales</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports['top_products'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $row->product_name }}</p>
                                @if($row->variation_name)
                                    <p class="text-xs text-gray-500">{{ $row->variation_name }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-500">{{ $row->product_sku ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $row->currency }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((int)$row->order_count) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((float)$row->total_quantity, 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">
                                {{ $row->currency }} {{ number_format((float)$row->total_sales, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                                No product sales data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Payment Summary --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Payment Summary</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Method</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Currency</th>
                        <th class="px-4 py-3 text-right">Payments</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                        <th class="px-4 py-3 text-right">Paid</th>
                        <th class="px-4 py-3 text-right">Refunded</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports['payments'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $row->payment_method)) }}</td>
                            <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</td>
                            <td class="px-4 py-3">{{ $row->currency }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((int)$row->total_payments) }}</td>
                            <td class="px-4 py-3 text-right">
                                {{ $row->currency }} {{ number_format((float)$row->total_amount, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right text-green-600">
                                {{ $row->currency }} {{ number_format((float)$row->total_paid, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right text-red-600">
                                {{ $row->currency }} {{ number_format((float)$row->total_refunded, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">
                                No payment data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Refund Summary --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Refund Summary</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($reports['refunds'] ?? [] as $row)
                <div class="rounded-lg border border-red-100 bg-red-50 p-4">
                    <p class="text-sm text-gray-600">{{ $row->currency }} Refunded</p>
                    <p class="text-xl font-bold text-red-600 mt-1">
                        {{ $row->currency }} {{ number_format((float)$row->total_refunded, 2) }}
                    </p>
                    <p class="text-xs text-gray-500 mt-2">
                        {{ number_format((int)$row->refunded_payment_count) }} payments with refunds
                    </p>
                </div>
            @empty
                <p class="text-sm text-gray-500">No refund data found.</p>
            @endforelse
        </div>
    </section>

    {{-- Inventory Valuation --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Inventory Valuation</h2>
        <p class="text-xs text-gray-500 mb-3">
            Valuation is calculated using current stock quantity multiplied by average cost.
            The inventory schema does not provide a currency field for this valuation.
        </p>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3">Warehouse</th>
                        <th class="px-4 py-3 text-right">Inventory Items</th>
                        <th class="px-4 py-3 text-right">Total Quantity</th>
                        <th class="px-4 py-3 text-right">Valuation</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports['inventory_valuation'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-3">{{ $row->branch_name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $row->warehouse_name }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((int)$row->inventory_item_count) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((float)$row->total_quantity, 4) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">
                                {{ number_format((float)$row->total_valuation, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                No inventory valuation data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Inventory Movements --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Inventory Movement Summary</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Transaction Type</th>
                        <th class="px-4 py-3">Branch</th>
                        <th class="px-4 py-3 text-right">Transactions</th>
                        <th class="px-4 py-3 text-right">Net Quantity</th>
                        <th class="px-4 py-3 text-right">Transaction Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports['inventory_movements'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-3 font-medium">
                                {{ ucfirst(str_replace('_', ' ', $row->transaction_type)) }}
                            </td>
                            <td class="px-4 py-3">{{ $row->branch_name }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((int)$row->total_transactions) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((float)$row->net_quantity, 4) }}</td>
                            <td class="px-4 py-3 text-right">
                                {{ number_format((float)$row->transaction_value, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                No inventory movement data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Purchase Summary --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Purchase Summary</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Currency</th>
                        <th class="px-4 py-3 text-right">Purchases</th>
                        <th class="px-4 py-3 text-right">Subtotal</th>
                        <th class="px-4 py-3 text-right">Discount</th>
                        <th class="px-4 py-3 text-right">Tax</th>
                        <th class="px-4 py-3 text-right">Shipping</th>
                        <th class="px-4 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports['purchases'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</td>
                            <td class="px-4 py-3">{{ $row->currency }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((int)$row->total_purchases) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((float)$row->subtotal, 2) }}</td>
                            <td class="px-4 py-3 text-right text-red-600">{{ number_format((float)$row->total_discount, 2) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((float)$row->total_tax, 2) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((float)$row->total_shipping, 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">
                                {{ $row->currency }} {{ number_format((float)$row->total_amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-gray-500">
                                No purchase data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Activity Summary --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Activity Summary</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3">Module</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3 text-right">Activities</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports['activities'] ?? [] as $row)
                        <tr>
                            <td class="px-4 py-3 font-medium">
                                {{ ucfirst(str_replace('_', ' ', $row->module ?? 'Other')) }}
                            </td>
                            <td class="px-4 py-3">
                                {{ ucfirst(str_replace('_', ' ', $row->action)) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">
                                {{ number_format((int)$row->total_activities) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-gray-500">
                                No activity data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection