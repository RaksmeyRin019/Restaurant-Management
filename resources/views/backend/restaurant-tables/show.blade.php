@extends('layouts.backend.app')

@section('content')

<div class="space-y-6 p-5 sm:p-8">

    {{-- Page Heading --}}
    <div>
        <p class="text-sm text-slate-400">
            Workspace / Restaurant Tables / Details
        </p>

        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            Restaurant Table Details
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            View restaurant table information and availability.
        </p>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Table Details --}}
    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">

        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-6 sm:flex-row sm:items-center">

            <div>
                <h2 class="text-2xl font-bold text-slate-900">
                    {{ $table->table_number }}
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $table->name ?? 'Unnamed table' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">

                @can('update', $table)
                    <a
                        href="{{ route('admin.restaurant-tables.edit', $table) }}"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Edit Table
                    </a>
                @endcan

                <a
                    href="{{ route('admin.restaurant-tables.index') }}"
                    class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50"
                >
                    Back to Tables
                </a>

            </div>

        </div>

        {{-- Information --}}
        <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">

            {{-- Branch --}}
            <div>
                <p class="text-sm font-medium text-slate-400">
                    Branch
                </p>

                <p class="mt-2 font-semibold text-slate-900">
                    {{ $table->branch?->name ?? '-' }}
                </p>
            </div>

            {{-- Table Number --}}
            <div>
                <p class="text-sm font-medium text-slate-400">
                    Table Number
                </p>

                <p class="mt-2 font-semibold text-slate-900">
                    {{ $table->table_number }}
                </p>
            </div>

            {{-- Table Name --}}
            <div>
                <p class="text-sm font-medium text-slate-400">
                    Table Name
                </p>

                <p class="mt-2 font-semibold text-slate-900">
                    {{ $table->name ?? '-' }}
                </p>
            </div>

            {{-- Capacity --}}
            <div>
                <p class="text-sm font-medium text-slate-400">
                    Capacity
                </p>

                <p class="mt-2 font-semibold text-slate-900">
                    {{ $table->capacity }} people
                </p>
            </div>

            {{-- Floor --}}
            <div>
                <p class="text-sm font-medium text-slate-400">
                    Floor
                </p>

                <p class="mt-2 font-semibold text-slate-900">
                    {{ $table->floor ?? '-' }}
                </p>
            </div>

            {{-- Zone --}}
            <div>
                <p class="text-sm font-medium text-slate-400">
                    Zone
                </p>

                <p class="mt-2 font-semibold text-slate-900">
                    {{ $table->zone ?? '-' }}
                </p>
            </div>

            {{-- Status --}}
            <div>
                <p class="text-sm font-medium text-slate-400">
                    Table Status
                </p>

                @php
                    $statusColors = [
                        'available' => 'bg-emerald-100 text-emerald-700',
                        'occupied' => 'bg-rose-100 text-rose-700',
                        'reserved' => 'bg-amber-100 text-amber-700',
                        'maintenance' => 'bg-slate-100 text-slate-600',
                    ];
                @endphp

                <div class="mt-2">
                    <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $statusColors[$table->status] ?? 'bg-slate-100 text-slate-600' }}">
                        {{ ucfirst($table->status) }}
                    </span>
                </div>
            </div>

            {{-- Active --}}
            <div>
                <p class="text-sm font-medium text-slate-400">
                    Active Status
                </p>

                <div class="mt-2">
                    @if($table->is_active)
                        <span class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            Active
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2 text-sm font-semibold text-slate-400">
                            <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                            Inactive
                        </span>
                    @endif
                </div>
            </div>

            {{-- Notes --}}
            <div class="sm:col-span-2">
                <p class="text-sm font-medium text-slate-400">
                    Notes
                </p>

                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $table->notes ?? 'No notes available.' }}
                </p>
            </div>

        </div>

        {{-- Footer --}}
        <div class="border-t border-slate-100 bg-slate-50/70 px-6 py-4">

            <div class="flex flex-col gap-2 text-xs text-slate-400 sm:flex-row sm:justify-between">

                <p>
                    Created:
                    {{ $table->created_at?->format('d M Y, h:i A') ?? '-' }}
                </p>

                <p>
                    Last Updated:
                    {{ $table->updated_at?->format('d M Y, h:i A') ?? '-' }}
                </p>

            </div>

        </div>

    </div>

</div>

@endsection
