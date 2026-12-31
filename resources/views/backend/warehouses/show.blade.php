
@extends('layouts.backend.app')

@section('title', 'Warehouse Details')

@section('content')
<div class="container mx-auto px-4 py-6">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Warehouse Details
            </h1>
            <p class="text-sm text-gray-500">
                View warehouse information
            </p>
        </div>

        <div class="flex gap-2">
            @can('warehouses.update')
                <a href="{{ route('admin.warehouses.edit', $warehouse->id) }}"
                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    Edit Warehouse
                </a>
            @endcan

            <a href="{{ route('admin.warehouses.index') }}"
               class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                Back
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <div>
                <p class="text-sm text-gray-500">Warehouse Name</p>
                <p class="font-semibold text-gray-800">
                    {{ $warehouse->name }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Warehouse Code</p>
                <p class="font-semibold text-gray-800">
                    {{ $warehouse->warehouse_code }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Branch</p>
                <p class="font-semibold text-gray-800">
                    {{ $warehouse->branch?->name ?? 'N/A' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Warehouse Type</p>
                <p class="font-semibold text-gray-800">
                    {{ ucfirst(str_replace('_', ' ', $warehouse->warehouse_type)) }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Default Warehouse</p>
                <p class="font-semibold text-gray-800">
                    {{ $warehouse->is_default ? 'Yes' : 'No' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Status</p>
                <span class="px-3 py-1 rounded-full text-sm
                    {{ $warehouse->status === 'active'
                        ? 'bg-green-100 text-green-700'
                        : 'bg-red-100 text-red-700' }}">
                    {{ ucfirst($warehouse->status) }}
                </span>
            </div>

            <div class="md:col-span-2">
                <p class="text-sm text-gray-500">Description</p>
                <p class="text-gray-800">
                    {{ $warehouse->description ?: 'No description' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Created At</p>
                <p class="text-gray-800">
                    {{ $warehouse->created_at?->format('d M Y H:i') }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Updated At</p>
                <p class="text-gray-800">
                    {{ $warehouse->updated_at?->format('d M Y H:i') }}
                </p>
            </div>

        </div>
    </div>
</div>
@endsection
