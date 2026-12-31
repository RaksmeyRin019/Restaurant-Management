
@extends('layouts.backend.app')

@section('title', 'Ingredient Details')

@section('content')
<div class="p-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Ingredient Details
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                View ingredient information.
            </p>
        </div>

        <div class="flex gap-3">
            @can('update', $ingredient)
                <a href="{{ route('admin.ingredients.edit', $ingredient->id) }}"
                   class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">
                    <i class="fas fa-edit mr-2"></i>
                    Edit
                </a>
            @endcan

            <a href="{{ route('admin.ingredients.index') }}"
               class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                <i class="fas fa-arrow-left mr-2"></i>
                Back
            </a>
        </div>
    </div>

    {{-- Ingredient Information --}}
    <div class="max-w-4xl bg-white border border-gray-200 rounded-xl shadow-sm">

        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 flex items-center justify-center rounded-xl bg-emerald-100">
                    <i class="fas fa-leaf text-emerald-600 text-xl"></i>
                </div>

                <div>
                    <h2 class="text-xl font-bold text-gray-800">
                        {{ $ingredient->name }}
                    </h2>
                    <p class="text-sm text-gray-500">
                        Ingredient #{{ $ingredient->id }}
                    </p>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-6">

            {{-- Name --}}
            <div>
                <p class="text-sm font-semibold text-gray-500 mb-1">
                    Ingredient Name
                </p>
                <p class="text-gray-800 font-medium">
                    {{ $ingredient->name }}
                </p>
            </div>

            <div class="border-t border-gray-100"></div>

            {{-- Description --}}
            <div>
                <p class="text-sm font-semibold text-gray-500 mb-1">
                    Description
                </p>
                <p class="text-gray-700 whitespace-pre-line">
                    {{ $ingredient->description ?: 'No description provided.' }}
                </p>
            </div>

            <div class="border-t border-gray-100"></div>

            {{-- Benefits --}}
            <div>
                <p class="text-sm font-semibold text-gray-500 mb-1">
                    Benefits
                </p>
                <p class="text-gray-700 whitespace-pre-line">
                    {{ $ingredient->benefits ?: 'No benefits provided.' }}
                </p>
            </div>

            <div class="border-t border-gray-100"></div>

            {{-- Timestamps --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm font-semibold text-gray-500 mb-1">
                        Created At
                    </p>
                    <p class="text-gray-700">
                        {{ $ingredient->created_at?->format('d M Y, h:i A') ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-500 mb-1">
                        Last Updated
                    </p>
                    <p class="text-gray-700">
                        {{ $ingredient->updated_at?->format('d M Y, h:i A') ?? '-' }}
                    </p>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
