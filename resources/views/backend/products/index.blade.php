
@extends('layouts.backend.app')

@section('title', 'Product Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Product Management
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage restaurant products and menus.
            </p>
        </div>

        @can('products.create')
            <a href="{{ route('admin.products.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                + Add Product
            </a>
        @endcan
    </div>

    {{-- Search and Filters --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('admin.products.index') }}"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Product name or SKU"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Category ID
                </label>
                <input type="number"
                       name="category_id"
                       value="{{ request('category_id') }}"
                       min="1"
                       placeholder="Category ID"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Product Type
                </label>
                <select name="product_type"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Types</option>
                    @foreach (['food', 'drink', 'retail', 'service'] as $type)
                        <option value="{{ $type }}"
                            @selected(request('product_type') === $type)>
                            {{ ucfirst($type) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Status
                </label>
                <select name="status"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Status</option>
                    <option value="active" @selected(request('status') === 'active')>
                        Active
                    </option>
                    <option value="inactive" @selected(request('status') === 'inactive')>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
                <button type="submit"
                        class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900">
                    Filter
                </button>

                <a href="{{ route('admin.products.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Product Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Products
                <span class="ml-1 text-sm font-normal text-gray-500">
                    ({{ $products->total() }})
                </span>
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Product
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            SKU
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Category
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Type
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Variations
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse ($products as $product)
                        <tr class="hover:bg-gray-50">

                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($product->image)
                                        <img src="{{ asset('storage/' . $product->image) }}"
                                             alt="{{ $product->name }}"
                                             class="h-11 w-11 rounded-lg object-cover">
                                    @else
                                        <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-gray-100 text-gray-400">
                                            <span class="text-lg">📦</span>
                                        </div>
                                    @endif

                                    <div>
                                        <p class="font-medium text-gray-800">
                                            {{ $product->name }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            ID: {{ $product->id }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $product->sku }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $product->category?->name ?? 'Uncategorized' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                                    {{ ucfirst($product->product_type) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $product->variations->count() }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if ($product->status === 'active')
                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="flex justify-end gap-2">

                                    @can('products.view')
                                        <a href="{{ route('admin.products.show', $product->id) }}"
                                           class="rounded-md px-2 py-1 text-sm text-blue-600 hover:bg-blue-50">
                                            View
                                        </a>
                                    @endcan

                                    @can('products.update')
                                        <a href="{{ route('admin.products.edit', $product->id) }}"
                                           class="rounded-md px-2 py-1 text-sm text-indigo-600 hover:bg-indigo-50">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('products.delete')
                                        <form method="POST"
                                              action="{{ route('admin.products.destroy', $product->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this product?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="rounded-md px-2 py-1 text-sm text-red-600 hover:bg-red-50">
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
                                class="px-5 py-12 text-center text-sm text-gray-500">
                                No products found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="border-t border-gray-200 px-5 py-4">
            {{ $products->links() }}
        </div>

    </div>
</div>
@endsection
