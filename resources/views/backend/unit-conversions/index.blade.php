
@extends('layouts.backend.app')

@section('title', 'Unit Conversion Management')

@section('content')
<div class="p-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Unit Conversion Management
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage conversion factors between measurement units.
            </p>
        </div>

        @can('create', App\Models\UnitConversion::class)
            <a href="{{ route('admin.unit-conversions.create') }}"
               class="inline-flex items-center gap-2 px-5 py-3 bg-emerald-600
                      text-white font-semibold rounded-lg hover:bg-emerald-700 transition">
                <i class="fas fa-plus"></i>
                Add Conversion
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

    {{-- Filters --}}
    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
        <form action="{{ route('admin.unit-conversions.index') }}"
              method="GET"
              class="grid grid-cols-1 md:grid-cols-4 gap-4">

            <div>
                <label for="search" class="block text-sm font-semibold text-gray-700 mb-2">
                    Search
                </label>

                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search unit name or abbreviation..."
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg
                           focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>

            <div>
                <label for="from_unit_id" class="block text-sm font-semibold text-gray-700 mb-2">
                    From Unit
                </label>

                <select
                    id="from_unit_id"
                    name="from_unit_id"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg
                           focus:ring-2 focus:ring-emerald-500 outline-none">

                    <option value="">All Units</option>

                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}"
                            {{ (string) request('from_unit_id') === (string) $unit->id ? 'selected' : '' }}>
                            {{ $unit->name }} ({{ $unit->abbreviation }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="to_unit_id" class="block text-sm font-semibold text-gray-700 mb-2">
                    To Unit
                </label>

                <select
                    id="to_unit_id"
                    name="to_unit_id"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg
                           focus:ring-2 focus:ring-emerald-500 outline-none">

                    <option value="">All Units</option>

                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}"
                            {{ (string) request('to_unit_id') === (string) $unit->id ? 'selected' : '' }}>
                            {{ $unit->name }} ({{ $unit->abbreviation }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <a href="{{ route('admin.unit-conversions.index') }}"
                   class="flex-1 text-center px-4 py-3 bg-gray-100 text-gray-700
                          font-semibold rounded-lg hover:bg-gray-200 transition">
                    Reset
                </a>

                <button type="submit"
                        class="flex-1 px-4 py-3 bg-emerald-600 text-white
                               font-semibold rounded-lg hover:bg-emerald-700 transition">
                    <i class="fas fa-search mr-1"></i>
                    Search
                </button>
            </div>
        </form>
    </div>

    {{-- Conversion Table --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

        <div class="p-5 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-800">
                Conversion List
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Total: {{ $conversions->total() }} conversions
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold uppercase text-gray-500">
                            #
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold uppercase text-gray-500">
                            From Unit
                        </th>

                        <th class="px-6 py-4 text-center text-xs font-bold uppercase text-gray-500">
                            Conversion
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold uppercase text-gray-500">
                            To Unit
                        </th>

                        <th class="px-6 py-4 text-right text-xs font-bold uppercase text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="bg-white divide-y divide-gray-100">

                    @forelse($conversions as $conversion)
                        <tr class="hover:bg-gray-50 transition">

                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ $conversions->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">
                                    {{ $conversion->fromUnit?->name ?? 'Unknown Unit' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $conversion->fromUnit?->abbreviation ?? '-' }}
                                </div>
                            </td>

                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center gap-2 px-4 py-2
                                             rounded-lg bg-emerald-50 text-emerald-700
                                             font-bold">
                                    × {{ $conversion->conversion_factor }}
                                </span>
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">
                                    {{ $conversion->toUnit?->name ?? 'Unknown Unit' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $conversion->toUnit?->abbreviation ?? '-' }}
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">

                                    @can('view', $conversion)
                                        <a href="{{ route('admin.unit-conversions.show', $conversion->id) }}"
                                           title="View"
                                           class="w-9 h-9 flex items-center justify-center rounded-lg
                                                  bg-blue-50 text-blue-600 hover:bg-blue-100">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endcan

                                    @can('update', $conversion)
                                        <a href="{{ route('admin.unit-conversions.edit', $conversion->id) }}"
                                           title="Edit"
                                           class="w-9 h-9 flex items-center justify-center rounded-lg
                                                  bg-amber-50 text-amber-600 hover:bg-amber-100">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan

                                    @can('delete', $conversion)
                                        <form action="{{ route('admin.unit-conversions.destroy', $conversion->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('Are you sure you want to delete this conversion?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    title="Delete"
                                                    class="w-9 h-9 flex items-center justify-center rounded-lg
                                                           bg-red-50 text-red-600 hover:bg-red-100">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <i class="fas fa-exchange-alt text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500 font-medium">
                                    No unit conversions found.
                                </p>
                                <p class="text-sm text-gray-400 mt-1">
                                    Create a conversion to get started.
                                </p>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($conversions->hasPages())
            <div class="p-5 border-t border-gray-200">
                {{ $conversions->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
