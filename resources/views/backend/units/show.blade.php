
@extends('layouts.backend.app')

@section('title', 'Unit Details')

@section('content')
<div class="p-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Unit Details</h1>
            <p class="text-sm text-gray-500 mt-1">
                View measurement unit information.
            </p>
        </div>

        <div class="flex gap-3">
            <a href="{{ route('admin.units.index') }}"
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                <i class="fas fa-arrow-left mr-2"></i>
                Back
            </a>

            @can('update', $unit)
                <a href="{{ route('admin.units.edit', $unit->id) }}"
                   class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition">
                    <i class="fas fa-edit mr-2"></i>
                    Edit Unit
                </a>
            @endcan
        </div>
    </div>

    {{-- Unit Information --}}
    <div class="max-w-4xl bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-gray-200 bg-gray-50">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 flex items-center justify-center rounded-xl
                            bg-emerald-100 text-emerald-700">
                    <i class="fas fa-balance-scale text-2xl"></i>
                </div>

                <div>
                    <h2 class="text-xl font-bold text-gray-800">
                        {{ $unit->name }}
                    </h2>
                    <p class="text-sm text-gray-500">
                        Unit ID: #{{ $unit->id }}
                    </p>
                </div>
            </div>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

            {{-- Name --}}
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Unit Name</p>
                <p class="text-base font-semibold text-gray-800">
                    {{ $unit->name }}
                </p>
            </div>

            {{-- Abbreviation --}}
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Abbreviation</p>
                <span class="inline-flex px-3 py-1 rounded-lg bg-blue-50 text-blue-700 font-semibold">
                    {{ $unit->abbreviation }}
                </span>
            </div>

            {{-- Unit Type --}}
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Unit Type</p>
                <p class="text-base font-semibold text-gray-800 capitalize">
                    {{ $unit->unit_type }}
                </p>
            </div>

            {{-- Status --}}
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Status</p>

                @if($unit->is_active)
                    <span class="inline-flex px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-sm font-semibold">
                        Active
                    </span>
                @else
                    <span class="inline-flex px-3 py-1 rounded-full bg-gray-100 text-gray-600 text-sm font-semibold">
                        Inactive
                    </span>
                @endif
            </div>

            {{-- Created --}}
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Created At</p>
                <p class="text-sm text-gray-700">
                    {{ $unit->created_at?->format('d M Y, h:i A') ?? '-' }}
                </p>
            </div>

            {{-- Updated --}}
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Last Updated</p>
                <p class="text-sm text-gray-700">
                    {{ $unit->updated_at?->format('d M Y, h:i A') ?? '-' }}
                </p>
            </div>

        </div>
    </div>

</div>
@endsection
