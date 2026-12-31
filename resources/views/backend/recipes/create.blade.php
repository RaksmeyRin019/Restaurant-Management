
@extends('layouts.backend.app')

@section('title', 'Create Recipe')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div>
        <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
            <a href="{{ route('admin.recipes.index') }}"
               class="hover:text-indigo-600">
                Recipes
            </a>
            <span>/</span>
            <span>Create</span>
        </div>

        <h1 class="text-2xl font-bold text-gray-800">
            Create Recipe
        </h1>

        <p class="mt-1 text-sm text-gray-500">
            Create a new product recipe and define its yield.
        </p>
    </div>

    {{-- Form --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        <form method="POST" action="{{ route('admin.recipes.store') }}">
            @csrf

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                {{-- Product --}}
                <div>
                    <label for="product_id"
                           class="mb-1 block text-sm font-medium text-gray-700">
                        Product <span class="text-red-500">*</span>
                    </label>

                    <select name="product_id"
                            id="product_id"
                            required
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                        <option value="">Select Product</option>

                        @foreach ($products as $product)
                            <option value="{{ $product->id }}"
                                @selected(old('product_id') == $product->id)>
                                {{ $product->name }} ({{ $product->sku }})
                            </option>
                        @endforeach
                    </select>

                    @error('product_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Branch --}}
                <div>
                    <label for="branch_id"
                           class="mb-1 block text-sm font-medium text-gray-700">
                        Branch
                    </label>

                    <select name="branch_id"
                            id="branch_id"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                        <option value="">
                            Central Recipe (All Branches)
                        </option>

                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}"
                                @selected(old('branch_id') == $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('branch_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <p class="mt-1 text-xs text-gray-500">
                        Leave empty to create a central default recipe.
                    </p>
                </div>

                {{-- Recipe Name --}}
                <div class="md:col-span-2">
                    <label for="name"
                           class="mb-1 block text-sm font-medium text-gray-700">
                        Recipe Name <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name') }}"
                           required
                           maxlength="255"
                           placeholder="Example: Fried Rice Standard Recipe"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Yield Quantity --}}
                <div>
                    <label for="yield_quantity"
                           class="mb-1 block text-sm font-medium text-gray-700">
                        Yield Quantity <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           name="yield_quantity"
                           id="yield_quantity"
                           value="{{ old('yield_quantity', 1) }}"
                           required
                           min="0.0001"
                           step="0.0001"
                           placeholder="1"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                    @error('yield_quantity')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Yield Unit --}}
                <div>
                    <label for="yield_unit_id"
                           class="mb-1 block text-sm font-medium text-gray-700">
                        Yield Unit <span class="text-red-500">*</span>
                    </label>

                    <select name="yield_unit_id"
                            id="yield_unit_id"
                            required
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                        <option value="">Select Unit</option>

                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}"
                                @selected(old('yield_unit_id') == $unit->id)>
                                {{ $unit->name }} ({{ $unit->abbreviation }})
                            </option>
                        @endforeach
                    </select>

                    @error('yield_unit_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Notes --}}
                <div class="md:col-span-2">
                    <label for="notes"
                           class="mb-1 block text-sm font-medium text-gray-700">
                        Notes
                    </label>

                    <textarea name="notes"
                              id="notes"
                              rows="4"
                              placeholder="Additional recipe instructions..."
                              class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>

                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Initial Status --}}
            <div class="mt-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-yellow-100 px-2.5 py-1 text-xs font-semibold text-yellow-700">
                        DRAFT
                    </span>

                    <span class="text-sm font-medium text-gray-700">
                        New recipes are created as Draft.
                    </span>
                </div>

                <p class="mt-1 text-xs text-gray-500">
                    Add recipe ingredients before activating this recipe.
                </p>
            </div>

            {{-- Actions --}}
            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:justify-end">

                <a href="{{ route('admin.recipes.index') }}"
                   class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>

                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Create Recipe
                </button>

            </div>

        </form>

    </div>
</div>
@endsection
