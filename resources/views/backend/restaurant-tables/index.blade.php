@extends('layouts.backend.app')

@section('content')

<div class="space-y-6 p-5 sm:p-8">

    {{-- Page Heading --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-sm text-slate-400">
                Workspace / Restaurant Tables
            </p>

            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                Restaurant Tables
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Manage seating and table availability across your branches.
            </p>
        </div>

        @can('create', \App\Models\RestaurantTable::class)
            <a href="{{ route('admin.restaurant-tables.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-600">
                <span class="text-lg">+</span>
                Add New Table
            </a>
        @endcan
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Matching Tables
            </p>

            <div class="mt-4 flex items-end justify-between">
                <h2 class="text-3xl font-bold text-slate-900">
                    {{ $tables->total() }}
                </h2>

                <span class="rounded-xl bg-emerald-50 p-3 text-emerald-600">
                    ▦
                </span>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Displayed on This Page
            </p>

            <div class="mt-4 flex items-end justify-between">
                <h2 class="text-3xl font-bold text-slate-900">
                    {{ $tables->count() }}
                </h2>

                <span class="rounded-xl bg-blue-50 p-3 text-blue-600">
                    ☷
                </span>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">
                Current Page
            </p>

            <div class="mt-4 flex items-end justify-between">
                <h2 class="text-3xl font-bold text-slate-900">
                    {{ $tables->currentPage() }}
                </h2>

                <span class="rounded-xl bg-violet-50 p-3 text-violet-600">
                    #
                </span>
            </div>
        </div>

    </div>

    {{-- Filters --}}
    <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">

        <div class="mb-5">
            <h2 class="font-semibold text-slate-900">
                Find Tables
            </h2>

            <p class="mt-1 text-xs text-slate-400">
                Search by table number, branch or status.
            </p>
        </div>

        <form method="GET"
              action="{{ route('admin.restaurant-tables.index') }}">

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

                {{-- Search --}}
                <div>
                    <label class="mb-2 block text-xs font-semibold text-slate-500">
                        Search
                    </label>

                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search tables..."
                        class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
                    >
                </div>

                {{-- Branch --}}
                <div>
                    <label class="mb-2 block text-xs font-semibold text-slate-500">
                        Branch
                    </label>

                    <select
                        name="branch_id"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
                    >
                        <option value="">All branches</option>

                        @foreach($branches as $branch)
                            <option
                                value="{{ $branch->id }}"
                                @selected((string) request('branch_id') === (string) $branch->id)
                            >
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Table Status --}}
                <div>
                    <label class="mb-2 block text-xs font-semibold text-slate-500">
                        Table Status
                    </label>

                    <select
                        name="status"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
                    >
                        <option value="">All statuses</option>

                        @foreach(['available', 'occupied', 'reserved', 'maintenance'] as $status)
                            <option
                                value="{{ $status }}"
                                @selected(request('status') === $status)
                            >
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Active Status --}}
                <div>
                    <label class="mb-2 block text-xs font-semibold text-slate-500">
                        Active Status
                    </label>

                    <select
                        name="is_active"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
                    >
                        <option value="">All</option>

                        <option value="1" @selected(request('is_active') === '1')>
                            Active
                        </option>

                        <option value="0" @selected(request('is_active') === '0')>
                            Inactive
                        </option>
                    </select>
                </div>

            </div>

            <div class="mt-5 flex justify-end gap-3 border-t border-slate-100 pt-4">

                <a href="{{ route('admin.restaurant-tables.index') }}"
                   class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>

                <button type="submit"
                        class="rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                    Search Tables
                </button>

            </div>
        </form>
    </div>

    {{-- Tables List --}}
    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">

        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center">
            <div>
                <h2 class="font-semibold text-slate-900">
                    All Tables
                </h2>

                <p class="mt-1 text-xs text-slate-400">
                    {{ $tables->total() }} matching records
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">

                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Table
                        </th>

                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Branch
                        </th>

                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Capacity
                        </th>

                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Location
                        </th>

                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Status
                        </th>

                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Active
                        </th>

                        <th class="px-5 py-4 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($tables as $table)

                        <tr class="transition hover:bg-slate-50/80">

                            {{-- Table Number --}}
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex items-center gap-3">

                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-sm font-bold text-emerald-700">
                                        {{ strtoupper(substr($table->table_number, 0, 2)) }}
                                    </div>

                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">
                                            {{ $table->table_number }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-slate-400">
                                            {{ $table->name ?? 'Dining table' }}
                                        </p>
                                    </div>

                                </div>
                            </td>

                            {{-- Branch --}}
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ $table->branch?->name ?? '-' }}
                            </td>

                            {{-- Capacity --}}
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ $table->capacity }} guests
                            </td>

                            {{-- Location --}}
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ $table->floor ?? '-' }}

                                @if($table->zone)
                                    <span class="text-slate-400">·</span>
                                    {{ $table->zone }}
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="whitespace-nowrap px-5 py-4">

                                @php
                                    $statusColors = [
                                        'available' => 'bg-emerald-100 text-emerald-700',
                                        'occupied' => 'bg-rose-100 text-rose-700',
                                        'reserved' => 'bg-amber-100 text-amber-700',
                                        'maintenance' => 'bg-slate-100 text-slate-600',
                                    ];
                                @endphp

                                <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $statusColors[$table->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($table->status) }}
                                </span>

                            </td>

                            {{-- Active --}}
                            <td class="whitespace-nowrap px-5 py-4">

                                @if($table->is_active)
                                    <span class="flex items-center gap-2 text-xs font-semibold text-emerald-700">
                                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="flex items-center gap-2 text-xs font-semibold text-slate-400">
                                        <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                                        Inactive
                                    </span>
                                @endif

                            </td>

                            {{-- Actions --}}
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex items-center justify-end gap-3 text-sm font-medium">

                                    @can('view', $table)
                                        <a href="{{ route('admin.restaurant-tables.show', $table) }}"
                                           class="text-slate-500 hover:text-emerald-600">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $table)
                                        <a href="{{ route('admin.restaurant-tables.edit', $table) }}"
                                           class="text-indigo-600 hover:text-indigo-800">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $table)
                                        <form method="POST"
                                              action="{{ route('admin.restaurant-tables.destroy', $table) }}"
                                              onsubmit="return confirm('Delete this table?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="text-rose-500 hover:text-rose-700">
                                                Delete
                                            </button>

                                        </form>
                                    @endcan

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="px-5 py-20 text-center">

                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400">
                                    ▦
                                </div>

                                <h3 class="mt-4 font-semibold text-slate-800">
                                    No tables found
                                </h3>

                                <p class="mt-1 text-sm text-slate-400">
                                    Try changing your filters or create a new table.
                                </p>

                                @can('create', \App\Models\RestaurantTable::class)
                                    <a href="{{ route('admin.restaurant-tables.create') }}"
                                       class="mt-4 inline-flex rounded-xl bg-emerald-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-600">
                                        Add your first table
                                    </a>
                                @endcan

                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center">

            <p class="text-xs text-slate-400">
                Showing {{ $tables->firstItem() ?? 0 }}–{{ $tables->lastItem() ?? 0 }}
                of {{ $tables->total() }} results
            </p>

            <div>
                {{ $tables->appends(request()->query())->links() }}
            </div>

        </div>

    </div>

</div>

@endsection
