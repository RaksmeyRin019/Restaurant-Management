@extends('layouts.backend.app')

@section('title', 'Warehouse Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Warehouse Management
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage warehouses across your branches.
            </p>
        </div>

        @can('warehouses.create')
            <a href="{{ route('admin.warehouses.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                + Add Warehouse
            </a>
        @endcan
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filters --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('admin.warehouses.index') }}"
              data-no-loading
              class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">

            <div class="xl:col-span-2">
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Warehouse name or code..."
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Branch
                </label>
                <select name="branch_id"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="">All Branches</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected(request('branch_id') == $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Status
                </label>
                <select name="status"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="">All Status</option>
                    <option value="active" @selected(request('status') === 'active')>
                        Active
                    </option>
                    <option value="inactive" @selected(request('status') === 'inactive')>
                        Inactive
                    </option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Default
                </label>
                <select name="is_default"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="">All</option>
                    <option value="1" @selected(request('is_default') === '1')>
                        Default
                    </option>
                    <option value="0" @selected(request('is_default') === '0')>
                        Not Default
                    </option>
                </select>
            </div>

            <div class="flex flex-wrap items-end gap-2 md:col-span-2 xl:col-span-5">
                <button type="submit"
                        class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                    Apply Filters
                </button>

                <a href="{{ route('admin.warehouses.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Warehouse Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Warehouse
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Code
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Branch
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Type
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase text-gray-500">
                            Default
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse ($warehouses as $warehouse)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="font-medium text-gray-900">
                                    {{ $warehouse->name }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    ID: {{ $warehouse->id }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                {{ $warehouse->warehouse_code }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                {{ $warehouse->branch?->name ?? 'N/A' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                {{ ucwords(str_replace('_', ' ', $warehouse->warehouse_type)) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-center">
                                @if ($warehouse->is_default)
                                    <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-medium text-indigo-700">
                                        Default
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-center">
                                @if ($warehouse->status === 'active')
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <div class="flex items-center justify-end gap-3">
                                    @can('view', $warehouse)
                                        <a href="{{ route('admin.warehouses.show', $warehouse->id) }}"
                                           class="font-medium text-indigo-600 hover:text-indigo-800">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $warehouse)
                                        <a href="{{ route('admin.warehouses.edit', $warehouse->id) }}"
                                           class="font-medium text-blue-600 hover:text-blue-800">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $warehouse)
                                        <form method="POST"
                                              action="{{ route('admin.warehouses.destroy', $warehouse->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this warehouse?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="font-medium text-red-600 hover:text-red-800">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"
                                class="px-6 py-10 text-center text-sm text-gray-500">
                                No warehouses found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="border-t border-gray-200 px-6 py-4">
            {{ $warehouses->withQueryString()->links() }}
        </div>
    </div>

</div>
@endsection
