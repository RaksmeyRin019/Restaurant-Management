
@extends('layouts.backend')

@section('content')
<div class="p-6 space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Product Variations
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage variations for {{ $product->name }}
            </p>
        </div>

        <div class="flex gap-2">
            <a href="{{ route('admin.products.show', $product) }}"
               class="px-4 py-2 border rounded-lg text-gray-700 hover:bg-gray-50">
                Back to Product
            </a>

            @can('create', [\App\Models\ProductVariation::class, $product])
                <a href="{{ route('admin.products.variations.create', $product) }}"
                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    + Add Variation
                </a>
            @endcan
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border p-4">
        <form method="GET"
              action="{{ route('admin.products.variations.index', $product) }}"
              class="grid grid-cols-1 md:grid-cols-4 gap-4">

            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search name or SKU..."
                   class="border rounded-lg px-3 py-2">

            <select name="status" class="border rounded-lg px-3 py-2">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>

            <select name="is_default" class="border rounded-lg px-3 py-2">
                <option value="">All Variations</option>
                <option value="1" @selected(request('is_default') === '1')>Default</option>
                <option value="0" @selected(request('is_default') === '0')>Not Default</option>
            </select>

            <div class="flex gap-2">
                <button type="submit"
                        class="flex-1 bg-gray-800 text-white rounded-lg px-4 py-2">
                    Filter
                </button>

                <a href="{{ route('admin.products.variations.index', $product) }}"
                   class="px-4 py-2 border rounded-lg">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-5 py-3">#</th>
                        <th class="px-5 py-3">Variation Name</th>
                        <th class="px-5 py-3">SKU</th>
                        <th class="px-5 py-3">Price</th>
                        <th class="px-5 py-3">Cost Price</th>
                        <th class="px-5 py-3">Default</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($variations as $variation)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3">
                                {{ $variations->firstItem() + $loop->index }}
                            </td>

                            <td class="px-5 py-3 font-medium text-gray-800">
                                {{ $variation->name }}
                            </td>

                            <td class="px-5 py-3">
                                {{ $variation->sku ?: '-' }}
                            </td>

                            <td class="px-5 py-3">
                                ${{ number_format((float) $variation->price, 2) }}
                            </td>

                            <td class="px-5 py-3">
                                ${{ number_format((float) $variation->cost_price, 2) }}
                            </td>

                            <td class="px-5 py-3">
                                @if($variation->is_default)
                                    <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full text-xs">
                                        Default
                                    </span>
                                @else
                                    -
                                @endif
                            </td>

                            <td class="px-5 py-3">
                                @if($variation->status === 'active')
                                    <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs">
                                        Active
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded-full text-xs">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    @can('view', $variation)
                                        <a href="{{ route('admin.products.variations.show', [$product, $variation]) }}"
                                           class="text-blue-600 hover:underline">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $variation)
                                        <a href="{{ route('admin.products.variations.edit', [$product, $variation]) }}"
                                           class="text-indigo-600 hover:underline">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $variation)
                                        <form method="POST"
                                              action="{{ route('admin.products.variations.destroy', [$product, $variation]) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this variation?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="text-red-600 hover:underline">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8"
                                class="px-5 py-10 text-center text-gray-500">
                                No product variations found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t">
            {{ $variations->links() }}
        </div>
    </div>

</div>
@endsection
