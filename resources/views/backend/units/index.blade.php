
@extends('layouts.backend.app')

@section('title', 'Unit Management')

@section('content')
<div class="p-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Unit Management
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage measurement units used by ingredients and inventory.
            </p>
        </div>

        @can('units.create')
            <a href="{{ route('admin.units.create') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-3
                      bg-gradient-to-r from-emerald-600 to-green-500
                      text-white font-semibold rounded-lg shadow-md
                      hover:from-emerald-700 hover:to-green-600
                      hover:shadow-lg transition-all">
                <i class="fas fa-plus"></i>
                Add Unit
            </a>
        @endcan
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Search and Filters --}}
    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
        <form action="{{ route('admin.units.index') }}"
              method="GET"
              class="grid grid-cols-1 md:grid-cols-4 gap-4">

            <div class="md:col-span-2">
                <label for="search" class="block text-sm font-semibold text-gray-700 mb-2">
                    Search
                </label>

                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search name, abbreviation, or type..."
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg
                           focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div>
                <label for="unit_type" class="block text-sm font-semibold text-gray-700 mb-2">
                    Unit Type
                </label>

                <input
                    type="text"
                    id="unit_type"
                    name="unit_type"
                    value="{{ request('unit_type') }}"
                    placeholder="e.g. weight, volume"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg
                           focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div>
                <label for="is_active" class="block text-sm font-semibold text-gray-700 mb-2">
                    Status
                </label>

                <select
                    id="is_active"
                    name="is_active"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg
                           focus:ring-2 focus:ring-emerald-500 outline-none">

                    <option value="">All Status</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>
                        Active
                    </option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="md:col-span-4 flex flex-wrap justify-end gap-3">
                <a href="{{ route('admin.units.index') }}"
                   class="px-5 py-2.5 bg-gray-100 text-gray-700 font-semibold
                          rounded-lg hover:bg-gray-200 transition">
                    <i class="fas fa-redo mr-2"></i>
                    Reset
                </a>

                <button type="submit"
                        class="px-5 py-2.5 bg-emerald-600 text-white font-semibold
                               rounded-lg hover:bg-emerald-700 transition">
                    <i class="fas fa-search mr-2"></i>
                    Search
                </button>
            </div>
        </form>
    </div>

    {{-- Unit Table --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between
                    gap-3 p-5 border-b border-gray-200">

            <div>
                <h2 class="text-lg font-bold text-gray-800">
                    Unit List
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Total: {{ $units->total() }} units
                </p>
            </div>

            <form method="GET" action="{{ route('admin.units.index') }}"
                  class="flex items-center gap-2">

                @foreach(request()->except('per_page', 'page') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach

                <label for="per_page" class="text-sm text-gray-600">
                    Show
                </label>

                <select id="per_page"
                        name="per_page"
                        onchange="this.form.submit()"
                        class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    @foreach([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}"
                            {{ request('per_page', 10) == $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-gray-500">
                            #
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-gray-500">
                            Unit Name
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-gray-500">
                            Abbreviation
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-gray-500">
                            Unit Type
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-gray-500">
                            Status
                        </th>

                        <th class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="bg-white divide-y divide-gray-100">

                    @forelse($units as $unit)
                        <tr class="hover:bg-gray-50 transition">

                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ $units->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4">
                                <span class="text-sm font-semibold text-gray-800">
                                    {{ $unit->name }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <span class="inline-flex px-3 py-1 rounded-lg
                                             bg-blue-50 text-blue-700 text-sm font-semibold">
                                    {{ $unit->abbreviation }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <span class="text-sm text-gray-600 capitalize">
                                    {{ $unit->unit_type }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                @if($unit->is_active)
                                    <span class="inline-flex px-3 py-1 rounded-full
                                                 bg-emerald-100 text-emerald-700
                                                 text-xs font-semibold">
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex px-3 py-1 rounded-full
                                                 bg-gray-100 text-gray-600
                                                 text-xs font-semibold">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">

                                    @can('view', $unit)
                                        <a href="{{ route('admin.units.show', $unit->id) }}"
                                           title="View"
                                           class="w-9 h-9 flex items-center justify-center
                                                  rounded-lg bg-blue-50 text-blue-600
                                                  hover:bg-blue-100 transition">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endcan

                                    @can('update', $unit)
                                        <a href="{{ route('admin.units.edit', $unit->id) }}"
                                           title="Edit"
                                           class="w-9 h-9 flex items-center justify-center
                                                  rounded-lg bg-amber-50 text-amber-600
                                                  hover:bg-amber-100 transition">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan

                                    @can('delete', $unit)
                                        <form action="{{ route('admin.units.destroy', $unit->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('Are you sure you want to delete this unit?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    title="Delete"
                                                    class="w-9 h-9 flex items-center justify-center
                                                           rounded-lg bg-red-50 text-red-600
                                                           hover:bg-red-100 transition">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-balance-scale text-4xl text-gray-300 mb-3"></i>
                                    <p class="text-gray-500 font-medium">
                                        No units found.
                                    </p>
                                    <p class="text-sm text-gray-400 mt-1">
                                        Add a new unit to get started.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($units->hasPages())
            <div class="p-5 border-t border-gray-200">
                {{ $units->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
