
@extends('layouts.backend')

@section('content')
<div class="p-6 max-w-4xl mx-auto space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Product Variation Details
            </h1>

            <p class="text-sm text-gray-500 mt-1">
                Product: {{ $product->name }}
            </p>
        </div>

        <div class="flex gap-2">
            <a href="{{ route('admin.products.variations.index', $product) }}"
               class="px-4 py-2 border rounded-lg text-gray-700 hover:bg-gray-50">
                Back
            </a>

            @can('update', $variation)
                <a href="{{ route('admin.products.variations.edit', [$product, $variation]) }}"
                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    Edit Variation
                </a>
            @endcan
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border p-6">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <div>
                <p class="text-sm text-gray-500">Variation Name</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $variation->name }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">SKU</p>
                <p class="font-semibold text-gray-800 mt-1">
                    {{ $variation->sku ?: '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Selling Price</p>
                <p class="font-semibold text-gray-800 mt-1">
                    ${{ number_format((float) $variation->price, 2) }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Cost Price</p>
                <p class="font-semibold text-gray-800 mt-1">
                    ${{ number_format((float) $variation->cost_price, 2) }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Default Variation</p>

                @if($variation->is_default)
                    <span class="inline-block mt-1 px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm">
                        Yes
                    </span>
                @else
                    <span class="inline-block mt-1 px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-sm">
                        No
                    </span>
                @endif
            </div>

            <div>
                <p class="text-sm text-gray-500">Status</p>

                @if($variation->status === 'active')
                    <span class="inline-block mt-1 px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm">
                        Active
                    </span>
                @else
                    <span class="inline-block mt-1 px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-sm">
                        Inactive
                    </span>
                @endif
            </div>

            <div>
                <p class="text-sm text-gray-500">Created At</p>
                <p class="text-gray-800 mt-1">
                    {{ $variation->created_at?->format('d M Y, h:i A') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Last Updated</p>
                <p class="text-gray-800 mt-1">
                    {{ $variation->updated_at?->format('d M Y, h:i A') ?? '-' }}
                </p>
            </div>

        </div>
    </div>

</div>
@endsection
