
@extends('layouts.backend.app')

@section('title', 'Edit Recipe')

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
            <a href="{{ route('admin.recipes.show', $recipe->id) }}"
               class="hover:text-indigo-600">
                {{ $recipe->name }}
            </a>
            <span>/</span>
            <span>Edit</span>
        </div>

        <h1 class="text-2xl font-bold text-gray-800">
            Edit Recipe
        </h1>

        <p class="mt-1 text-sm text-gray-500">
            Update recipe information.
        </p>
    </div>

    {{-- Recipe Information --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Product
                </p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $recipe->product?->name ?? 'N/A' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Branch
                </p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $recipe->branch?->name ?? 'Central Recipe' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Version
                </p>
                <p class="mt-1 font-semibold text-gray-800">
                    V{{ $recipe->version }}
                </p>
            </div>

        </div>
    </div>

    {{-- Edit Form --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        <form method="POST"
              action="{{ route('admin.recipes.update', $recipe->id) }}">

            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                {{-- Recipe Name --}}
                <div class="md:col-span-2">
                    <label for="name"
                           class="mb-1 block text-sm font-medium text-gray-700">
                        Recipe Name <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name', $recipe->name) }}"
                           required
                           maxlength="255"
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
                           value="{{ old('yield_quantity', $recipe->yield_quantity) }}"
                           required
                           min="0.0001"
                           step="0.0001"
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

                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}"
                                @selected(old('yield_unit_id', $recipe->yield_unit_id) == $unit->id)>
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
                              class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes', $recipe->notes) }}</textarea>

                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Warning --}}
            <div class="mt-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <p class="text-sm font-medium text-yellow-800">
                    Recipe Version: V{{ $recipe->version }}
                </p>

                <p class="mt-1 text-xs text-yellow-700">
                    Only non-active recipes can be edited. To modify an active recipe, create a new version.
                </p>
            </div>

            {{-- Actions --}}
            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:justify-end">

                <a href="{{ route('admin.recipes.show', $recipe->id) }}"
                   class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>

                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Update Recipe
                </button>

            </div>

        </form>

    </div>
</div>
@endsection
