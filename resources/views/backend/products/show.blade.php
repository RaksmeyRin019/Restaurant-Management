
@extends('layouts.backend.app')

@section('title', 'Product Details')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <a href="{{ route('admin.products.index') }}"
               class="text-sm text-indigo-600 hover:text-indigo-800">
                ← Back to Products
            </a>

            <h1 class="mt-3 text-2xl font-bold text-gray-800">
                Product Details
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                View product information and variations.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            @can('viewAny', [\App\Models\ProductVariation::class, $product])
                <a href="{{ route('admin.products.variations.index', $product->id) }}"
                   class="inline-flex items-center justify-center rounded-lg bg-purple-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-purple-700">
                    Manage Variations
                </a>
            @endcan

            @can('products.update')
                <a href="{{ route('admin.products.edit', $product->id) }}"
                   class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Edit Product
                </a>
            @endcan

        </div>
    </div>

    {{-- Product Information --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-lg font-semibold text-gray-800">
                Basic Information
            </h2>
        </div>

        <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-3">

            {{-- Product Image --}}
            <div>
                @if ($product->image)
                    <img src="{{ asset('storage/' . $product->image) }}"
                         alt="{{ $product->name }}"
                         class="h-64 w-full rounded-xl border border-gray-200 object-cover">
                @else
                    <div class="flex h-64 w-full items-center justify-center rounded-xl bg-gray-100 text-6xl">
                        📦
                    </div>
                @endif
            </div>

            {{-- Product Details --}}
            <div class="space-y-5 md:col-span-2">

                <div>
                    <p class="text-sm text-gray-500">Product Name</p>
                    <h2 class="mt-1 text-xl font-bold text-gray-800">
                        {{ $product->name }}
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <div>
                        <p class="text-sm text-gray-500">SKU</p>
                        <p class="mt-1 font-medium text-gray-800">
                            {{ $product->sku }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Category</p>
                        <p class="mt-1 font-medium text-gray-800">
                            {{ $product->category?->name ?? 'Uncategorized' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Product Type</p>
                        <p class="mt-1 font-medium text-gray-800">
                            {{ ucfirst($product->product_type) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Status</p>

                        @if ($product->status === 'active')
                            <span class="mt-1 inline-flex rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                                Active
                            </span>
                        @else
                            <span class="mt-1 inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                Inactive
                            </span>
                        @endif
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Created At</p>
                        <p class="mt-1 font-medium text-gray-800">
                            {{ $product->created_at?->format('d M Y, h:i A') ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Last Updated</p>
                        <p class="mt-1 font-medium text-gray-800">
                            {{ $product->updated_at?->format('d M Y, h:i A') ?? '-' }}
                        </p>
                    </div>

                </div>

                <div>
                    <p class="text-sm text-gray-500">Description</p>
                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700">
                        {{ $product->description ?: 'No description available.' }}
                    </p>
                </div>

            </div>
        </div>
    </div>

    {{-- Product Variations --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="flex flex-col gap-3 border-b border-gray-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="text-lg font-semibold text-gray-800">
                    Product Variations
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Available variations for this product.
                </p>
            </div>

            <div class="flex items-center gap-2">

                <span class="rounded-full bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-700">
                    {{ $product->variations->count() }} Variations
                </span>

                @can('create', [\App\Models\ProductVariation::class, $product])
                    <a href="{{ route('admin.products.variations.create', $product->id) }}"
                       class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        + Add Variation
                    </a>
                @endcan

            </div>
        </div>

        <div class="overflow-x-auto">

            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Variation
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            SKU
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Price
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Cost Price
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Default
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>

                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">

                    @forelse ($product->variations as $variation)
                        <tr class="hover:bg-gray-50">

                            <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-800">
                                {{ $variation->name }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                {{ $variation->sku ?: '-' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-800">
                                ${{ number_format((float) $variation->price, 2) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                ${{ number_format((float) $variation->cost_price, 2) }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($variation->is_default)
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                                        Default
                                    </span>
                                @else
                                    <span class="text-sm text-gray-500">No</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($variation->status === 'active')
                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex justify-end gap-3 text-sm">

                                    @can('view', $variation)
                                        <a href="{{ route('admin.products.variations.show', [$product->id, $variation->id]) }}"
                                           class="font-medium text-blue-600 hover:text-blue-800">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $variation)
                                        <a href="{{ route('admin.products.variations.edit', [$product->id, $variation->id]) }}"
                                           class="font-medium text-indigo-600 hover:text-indigo-800">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $variation)
                                        <form method="POST"
                                              action="{{ route('admin.products.variations.destroy', [$product->id, $variation->id]) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this variation?')">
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
                                No variations have been added to this product yet.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>

        </div>
    </div>

    {{-- Product Add-ons --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-lg font-semibold text-gray-800">
                Product Add-ons
            </h2>
        </div>

        <div class="p-6">

            @forelse ($product->addOns as $addOn)
                <div class="flex items-center justify-between border-b border-gray-100 py-3 last:border-0">

                    <div>
                        <p class="font-medium text-gray-800">
                            {{ $addOn->name }}
                        </p>

                        <p class="text-sm text-gray-500">
                            SKU: {{ $addOn->sku ?: '-' }}
                        </p>
                    </div>

                    <div class="text-right">
                        <p class="font-semibold text-gray-800">
                            ${{ number_format((float) $addOn->price, 2) }}
                        </p>

                        @if ($addOn->pivot->is_required)
                            <span class="text-xs font-medium text-red-600">
                                Required
                            </span>
                        @else
                            <span class="text-xs text-gray-500">
                                Optional
                            </span>
                        @endif
                    </div>

                </div>
            @empty
                <p class="text-center text-sm text-gray-500">
                    No add-ons assigned to this product.
                </p>
            @endforelse

        </div>
    </div>

</div>
@endsection
