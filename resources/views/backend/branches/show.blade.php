@extends('layouts.backend.app')

@section('title', 'Branch Details')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Branch Details
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                View branch information and related resources.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            <a
                href="{{ route('admin.branches.index') }}"
                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
            >
                Back
            </a>

            @can('branches.update')
                <a
                    href="{{ route('admin.branches.edit', $branch) }}"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Edit Branch
                </a>
            @endcan

        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Overview Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Branch ID</p>
            <p class="mt-2 text-2xl font-bold text-gray-800">
                #{{ $branch->id }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Warehouses</p>
            <p class="mt-2 text-2xl font-bold text-gray-800">
                {{ $branch->warehouses->count() }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Assigned Users</p>
            <p class="mt-2 text-2xl font-bold text-gray-800">
                {{ $branch->users->count() }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Restaurant Tables</p>
            <p class="mt-2 text-2xl font-bold text-gray-800">
                {{ $branch->restaurantTables->count() }}
            </p>
        </div>

    </div>

    {{-- Branch Information --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-5 py-4">
                <h2 class="font-semibold text-gray-800">
                    General Information
                </h2>
            </div>

            <div class="divide-y divide-gray-100">

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Branch Name</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->name }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Branch Code</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->branch_code }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Restaurant</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->restaurant?->name ?? '—' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Status</span>
                    <span>
                        @if($branch->status === 'active')
                            <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                Active
                            </span>
                        @else
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                Inactive
                            </span>
                        @endif
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Timezone</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->timezone }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Created At</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->created_at?->format('d M Y, h:i A') ?? '—' }}
                    </span>
                </div>

            </div>
        </div>

        {{-- Contact Information --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-5 py-4">
                <h2 class="font-semibold text-gray-800">
                    Contact & Address
                </h2>
            </div>

            <div class="divide-y divide-gray-100">

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Email</span>
                    <span class="break-all text-right text-sm font-medium text-gray-800">
                        {{ $branch->email ?? '—' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Phone</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->phone ?? '—' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Address</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->address ?? '—' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">City</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->city ?? '—' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Province</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->province ?? '—' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 px-5 py-4">
                    <span class="text-sm text-gray-500">Postal Code</span>
                    <span class="text-right text-sm font-medium text-gray-800">
                        {{ $branch->postal_code ?? '—' }}
                    </span>
                </div>

            </div>
        </div>

    </div>

    {{-- Warehouses --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Warehouses
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Warehouse
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Code
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($branch->warehouses as $warehouse)
                        <tr>
                            <td class="px-5 py-4 text-sm font-medium text-gray-800">
                                {{ $warehouse->name }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ $warehouse->warehouse_code ?? '—' }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ $warehouse->status ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-gray-500">
                                No warehouses found for this branch.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Assigned Users --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Assigned Users
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Name
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Email
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Assignment Status
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($branch->users as $user)
                        <tr>
                            <td class="px-5 py-4 text-sm font-medium text-gray-800">
                                {{ $user->name }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ $user->email }}
                            </td>

                            <td class="px-5 py-4">
                                @if($user->pivot->status === 'active')
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                        {{ ucfirst($user->pivot->status) }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-gray-500">
                                No users assigned to this branch.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Restaurant Tables --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Restaurant Tables
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Table
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Capacity
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($branch->restaurantTables as $table)
                        <tr>
                            <td class="px-5 py-4 text-sm font-medium text-gray-800">
                                {{ $table->name ?: $table->table_number }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ $table->capacity }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ ucfirst($table->status) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-gray-500">
                                No restaurant tables found for this branch.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection