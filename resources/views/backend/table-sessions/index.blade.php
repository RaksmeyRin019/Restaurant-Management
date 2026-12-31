@extends('layouts.Backend.app')

@section('title', 'Table Sessions')

@section('content')
<div class="p-4 sm:p-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Table Sessions</h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage restaurant table sessions and customer occupancy.
            </p>
        </div>

        <div class="text-sm text-gray-500">
            Total sessions:
            <span class="font-semibold text-gray-800">
                {{ $sessions->total() }}
            </span>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 p-4 text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg bg-red-50 border border-red-200 p-4 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg bg-red-50 border border-red-200 p-4">
            <p class="font-semibold text-red-700 mb-2">
                Please correct the following errors:
            </p>
            <ul class="list-disc pl-5 text-sm text-red-600 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Open Session Form --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="px-5 py-4 border-b border-gray-200">
            <h2 class="font-semibold text-gray-800">
                Open New Table Session
            </h2>
        </div>

        <form method="POST"
              action="{{ route('admin.table-sessions.store') }}"
              class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Restaurant Table <span class="text-red-500">*</span>
                </label>

                <select name="restaurant_table_id"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select table</option>

                    @foreach($tables as $table)
                        <option value="{{ $table->id }}"
                            @selected(old('restaurant_table_id') == $table->id)>
                            {{ $table->table_number }}
                            {{ $table->name ? ' - '.$table->name : '' }}
                            ({{ $table->branch->name ?? 'Branch' }})
                            - {{ ucfirst($table->status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Customer Name
                </label>
                <input type="text"
                       name="customer_name"
                       value="{{ old('customer_name') }}"
                       maxlength="255"
                       placeholder="Enter customer name"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Customer Phone
                </label>
                <input type="text"
                       name="customer_phone"
                       value="{{ old('customer_phone') }}"
                       maxlength="30"
                       placeholder="Enter phone number"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Guest Count <span class="text-red-500">*</span>
                </label>
                <input type="number"
                       name="guest_count"
                       value="{{ old('guest_count', 1) }}"
                       min="1"
                       required
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="md:col-span-2 xl:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Notes
                </label>
                <input type="text"
                       name="notes"
                       value="{{ old('notes') }}"
                       placeholder="Optional session notes"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="md:col-span-2 xl:col-span-3 flex justify-end">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 transition">
                    <i class="fas fa-plus"></i>
                    Open Session
                </button>
            </div>
        </form>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <form method="GET"
              action="{{ route('admin.table-sessions.index') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Branch
                </label>
                <select name="branch_id"
                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected(($filters['branch_id'] ?? '') == $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Table
                </label>
                <select name="restaurant_table_id"
                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Tables</option>
                    @foreach($tables as $table)
                        <option value="{{ $table->id }}"
                            @selected(($filters['restaurant_table_id'] ?? '') == $table->id)>
                            {{ $table->table_number }}
                            {{ $table->name ? ' - '.$table->name : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Session Status
                </label>
                <select name="status"
                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>
                        Active
                    </option>
                    <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>
                        Closed
                    </option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Search
                </label>
                <input type="text"
                       name="search"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Session, customer, phone, table..."
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap justify-end gap-2">
                <a href="{{ route('admin.table-sessions.index') }}"
                   class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 text-sm hover:bg-gray-50">
                    Reset
                </a>

                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-gray-800 text-white text-sm hover:bg-gray-900">
                    <i class="fas fa-filter mr-1"></i>
                    Apply Filters
                </button>
            </div>
        </form>
    </div>

    {{-- Sessions Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200">
            <h2 class="font-semibold text-gray-800">Session History</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Session
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Table / Branch
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Customer
                        </th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">
                            Guests
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Started
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">
                            Ended
                        </th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase">
                            Status
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">
                            Action
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($sessions as $session)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="text-sm font-semibold text-gray-800">
                                    {{ $session->session_number }}
                                </span>
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ $session->opener->name ?? 'Unknown' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <p class="text-sm font-medium text-gray-800">
                                    {{ $session->restaurantTable->table_number ?? 'N/A' }}
                                    @if($session->restaurantTable?->name)
                                        - {{ $session->restaurantTable->name }}
                                    @endif
                                </p>
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ $session->restaurantTable->branch->name ?? 'N/A' }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="text-sm text-gray-800">
                                    {{ $session->customer_name ?: 'Walk-in Customer' }}
                                </p>
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ $session->customer_phone ?: '-' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-center text-sm text-gray-700">
                                {{ $session->guest_count }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $session->started_at?->format('d M Y, h:i A') ?? '-' }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $session->ended_at?->format('d M Y, h:i A') ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if($session->status === 'active')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                        Closed
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @if($session->status === 'active')
                                    <form method="POST"
                                          action="{{ route('admin.table-sessions.close', $session->id) }}"
                                          onsubmit="return confirm('Are you sure you want to close this table session?');">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-semibold hover:bg-red-100">
                                            <i class="fas fa-lock mr-1"></i>
                                            Close Session
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">Completed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <div class="text-gray-400 mb-2">
                                    <i class="fas fa-chair text-3xl"></i>
                                </div>
                                <p class="text-sm font-medium text-gray-600">
                                    No table sessions found.
                                </p>
                                <p class="text-xs text-gray-400 mt-1">
                                    Open a new session to get started.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-gray-200">
            {{ $sessions->links() }}
        </div>
    </div>
</div>
@endsection
