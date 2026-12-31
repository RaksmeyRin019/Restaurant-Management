
@extends('layouts.backend')

@section('content')
<div class="p-6 max-w-4xl mx-auto space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-800">
            Edit Product Variation
        </h1>
        <p class="text-sm text-gray-500 mt-1">
            Product: {{ $product->name }}
        </p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border p-6">

        <form method="POST"
              action="{{ route('admin.products.variations.update', [$product, $variation]) }}"
              class="space-y-5">

            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Variation Name <span class="text-red-500">*</span>
                </label>

                <input type="text"
                       name="name"
                       value="{{ old('name', $variation->name) }}"
                       class="w-full border rounded-lg px-3 py-2 @error('name') border-red-500 @enderror">

                @error('name')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    SKU
                </label>

                <input type="text"
                       name="sku"
                       value="{{ old('sku', $variation->sku) }}"
                       placeholder="Optional SKU"
                       class="w-full border rounded-lg px-3 py-2 @error('sku') border-red-500 @enderror">

                @error('sku')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Selling Price (USD) <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           name="price"
                           step="0.01"
                           min="0"
                           value="{{ old('price', $variation->price) }}"
                           class="w-full border rounded-lg px-3 py-2 @error('price') border-red-500 @enderror">

                    @error('price')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Cost Price (USD) <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           name="cost_price"
                           step="0.01"
                           min="0"
                           value="{{ old('cost_price', $variation->cost_price) }}"
                           class="w-full border rounded-lg px-3 py-2 @error('cost_price') border-red-500 @enderror">

                    @error('cost_price')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Status <span class="text-red-500">*</span>
                </label>

                <select name="status"
                        class="w-full border rounded-lg px-3 py-2 @error('status') border-red-500 @enderror">
                    <option value="active" @selected(old('status', $variation->status) === 'active')>
                        Active
                    </option>

                    <option value="inactive" @selected(old('status', $variation->status) === 'inactive')>
                        Inactive
                    </option>
                </select>

                @error('status')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-start gap-3">
                <input type="checkbox"
                       name="is_default"
                       value="1"
                       id="is_default"
                       @checked(old('is_default', $variation->is_default))
                       class="mt-1 rounded border-gray-300">

                <div>
                    <label for="is_default" class="font-medium text-gray-700">
                        Set as Default Variation
                    </label>

                    <p class="text-sm text-gray-500">
                        Setting this as default will replace the existing default variation.
                    </p>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t">
                <a href="{{ route('admin.products.variations.index', $product) }}"
                   class="px-5 py-2 border rounded-lg text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>

                <button type="submit"
                        class="px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    Update Variation
                </button>
            </div>

        </form>
    </div>
</div>
@endsection
