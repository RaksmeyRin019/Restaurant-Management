
@extends('layouts.backend.app')

@section('title', 'Create Product')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    {{-- Header --}}
    <div>
        <a href="{{ route('admin.products.index') }}"
           class="text-sm text-indigo-600 hover:text-indigo-800">
            ← Back to Products
        </a>

        <h1 class="mt-3 text-2xl font-bold text-gray-800">
            Create Product
        </h1>

        <p class="mt-1 text-sm text-gray-500">
            Add a new product to your restaurant catalog.
        </p>
    </div>

    {{-- Form --}}
    <form action="{{ route('admin.products.store') }}"
          method="POST"
          enctype="multipart/form-data"
          class="space-y-6">

        @csrf

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <h2 class="mb-5 text-lg font-semibold text-gray-800">
                Product Information
            </h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                {{-- Product Name --}}
                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-gray-700">
                        Product Name <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           maxlength="180"
                           placeholder="Enter product name"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- SKU --}}
                <div>
                    <label for="sku" class="mb-1 block text-sm font-medium text-gray-700">
                        SKU <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           id="sku"
                           name="sku"
                           value="{{ old('sku') }}"
                           required
                           maxlength="100"
                           placeholder="e.g. FOOD-001"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                    @error('sku')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Category ID --}}
                <div>
                    <label for="category_id" class="mb-1 block text-sm font-medium text-gray-700">
                        Category ID
                    </label>

                    <input type="number"
                           id="category_id"
                           name="category_id"
                           value="{{ old('category_id') }}"
                           min="1"
                           placeholder="Enter category ID (optional)"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                    @error('category_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Product Type --}}
                <div>
                    <label for="product_type" class="mb-1 block text-sm font-medium text-gray-700">
                        Product Type <span class="text-red-500">*</span>
                    </label>

                    <select id="product_type"
                            name="product_type"
                            required
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                        <option value="">Select product type</option>

                        @foreach ([
                            'food' => 'Food',
                            'drink' => 'Drink',
                            'retail' => 'Retail',
                            'service' => 'Service',
                        ] as $value => $label)
                            <option value="{{ $value }}"
                                @selected(old('product_type', 'food') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach

                    </select>

                    @error('product_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Status --}}
                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                        Status <span class="text-red-500">*</span>
                    </label>

                    <select id="status"
                            name="status"
                            required
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                        <option value="active" @selected(old('status', 'active') === 'active')>
                            Active
                        </option>

                        <option value="inactive" @selected(old('status') === 'inactive')>
                            Inactive
                        </option>

                    </select>

                    @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Image --}}
                <div>
                    <label for="image" class="mb-1 block text-sm font-medium text-gray-700">
                        Product Image
                    </label>

                    <input type="file"
                           id="image"
                           name="image"
                           accept=".jpg,.jpeg,.png,.webp"
                           class="w-full rounded-lg border border-gray-300 text-sm file:mr-4 file:rounded-l-lg file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-medium">

                    <p class="mt-1 text-xs text-gray-500">
                        JPG, JPEG, PNG or WEBP. Maximum 5MB.
                    </p>

                    @error('image')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="md:col-span-2">
                    <label for="description" class="mb-1 block text-sm font-medium text-gray-700">
                        Description
                    </label>

                    <textarea id="description"
                              name="description"
                              rows="4"
                              placeholder="Enter product description..."
                              class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description') }}</textarea>

                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">

            <a href="{{ route('admin.products.index') }}"
               class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Create Product
            </button>

        </div>

    </form>
</div>
@endsection
