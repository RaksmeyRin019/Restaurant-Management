
@extends('layouts.backend.app')

@section('title', 'Unit Conversion Details')

@section('content')
<div class="p-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Unit Conversion Details
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                View conversion information and calculation.
            </p>
        </div>

        <div class="flex flex-wrap gap-3">

            <a href="{{ route('admin.unit-conversions.index') }}"
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                <i class="fas fa-arrow-left mr-2"></i>
                Back
            </a>

            @can('update', $conversion)
                <a href="{{ route('admin.unit-conversions.edit', $conversion->id) }}"
                   class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition">
                    <i class="fas fa-edit mr-2"></i>
                    Edit Conversion
                </a>
            @endcan

        </div>
    </div>

    {{-- Conversion Details --}}
    <div class="max-w-4xl bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-gray-200 bg-gray-50">
            <h2 class="text-lg font-bold text-gray-800">
                Conversion Information
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Conversion ID: #{{ $conversion->id }}
            </p>
        </div>

        <div class="p-6">

            {{-- Conversion Display --}}
            <div class="grid grid-cols-1 md:grid-cols-3 items-center gap-5">

                <div class="p-5 bg-blue-50 rounded-xl text-center">
                    <p class="text-xs font-semibold uppercase text-blue-600 mb-2">
                        From Unit
                    </p>

                    <h3 class="text-xl font-bold text-gray-800">
                        {{ $conversion->fromUnit?->name ?? 'Unknown Unit' }}
                    </h3>

                    <p class="text-sm text-blue-700 font-semibold mt-2">
                        {{ $conversion->fromUnit?->abbreviation ?? '-' }}
                    </p>

                    <p class="text-xs text-gray-500 mt-2">
                        Type: {{ $conversion->fromUnit?->unit_type ?? '-' }}
                    </p>
                </div>

                <div class="text-center">
                    <div class="text-3xl font-bold text-emerald-600">
                        × {{ $conversion->conversion_factor }}
                    </div>

                    <div class="my-3 flex items-center justify-center gap-2">
                        <div class="h-px bg-gray-300 flex-1"></div>
                        <i class="fas fa-arrow-right text-emerald-600"></i>
                        <div class="h-px bg-gray-300 flex-1"></div>
                    </div>

                    <p class="text-xs text-gray-500">
                        Conversion Factor
                    </p>
                </div>

                <div class="p-5 bg-emerald-50 rounded-xl text-center">
                    <p class="text-xs font-semibold uppercase text-emerald-600 mb-2">
                        To Unit
                    </p>

                    <h3 class="text-xl font-bold text-gray-800">
                        {{ $conversion->toUnit?->name ?? 'Unknown Unit' }}
                    </h3>

                    <p class="text-sm text-emerald-700 font-semibold mt-2">
                        {{ $conversion->toUnit?->abbreviation ?? '-' }}
                    </p>

                    <p class="text-xs text-gray-500 mt-2">
                        Type: {{ $conversion->toUnit?->unit_type ?? '-' }}
                    </p>
                </div>

            </div>

            {{-- Formula --}}
            <div class="mt-8 p-5 bg-gray-50 border border-gray-200 rounded-xl">
                <h3 class="font-bold text-gray-800 mb-3">
                    Conversion Formula
                </h3>

                <p class="text-sm text-gray-600">
                    Target Quantity = Source Quantity × Conversion Factor
                </p>

                <p class="mt-3 text-lg font-semibold text-gray-800">
                    1 {{ $conversion->fromUnit?->abbreviation ?? '-' }}
                    = {{ $conversion->conversion_factor }}
                    {{ $conversion->toUnit?->abbreviation ?? '-' }}
                </p>
            </div>

            {{-- Timestamps --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8 pt-6 border-t border-gray-200">

                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">
                        Created At
                    </p>

                    <p class="text-sm text-gray-700">
                        {{ $conversion->created_at?->format('d M Y, h:i A') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm font-medium text-gray-500 mb-1">
                        Last Updated
                    </p>

                    <p class="text-sm text-gray-700">
                        {{ $conversion->updated_at?->format('d M Y, h:i A') ?? '-' }}
                    </p>
                </div>

            </div>

        </div>
    </div>

</div>
@endsection
