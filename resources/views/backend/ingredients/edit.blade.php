
@extends('layouts.backend.app')

@section('title', 'Edit Ingredient')

@section('content')
<div class="p-6 space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-800">
            Edit Ingredient
        </h1>
        <p class="text-sm text-gray-500 mt-1">
            Update the information for this ingredient.
        </p>
    </div>

    {{-- Form Card --}}
    <div class="max-w-4xl bg-white rounded-xl shadow-sm border border-gray-200">

        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-800">
                <i class="fas fa-edit text-emerald-600 mr-2"></i>
                Ingredient Information
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Modify the ingredient details below.
            </p>
        </div>

        <form action="{{ route('admin.ingredients.update', $ingredient->id) }}"
              method="POST"
              class="p-6">

            @csrf
            @method('PUT')

            <div class="space-y-6">

                {{-- Ingredient Name --}}
                <div>
                    <label for="name"
                           class="block text-sm font-semibold text-gray-700 mb-2">
                        Ingredient Name
                        <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $ingredient->name) }}"
                        placeholder="Enter ingredient name"
                        required
                        maxlength="255"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500
                               focus:border-emerald-500 outline-none
                               @error('name') border-red-500 @enderror">

                    @error('name')
                        <p class="text-sm text-red-600 mt-2">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Description --}}
                <div>
                    <label for="description"
                           class="block text-sm font-semibold text-gray-700 mb-2">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        placeholder="Enter ingredient description..."
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500
                               focus:border-emerald-500 outline-none
                               @error('description') border-red-500 @enderror">{{ old('description', $ingredient->description) }}</textarea>

                    @error('description')
                        <p class="text-sm text-red-600 mt-2">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Benefits --}}
                <div>
                    <label for="benefits"
                           class="block text-sm font-semibold text-gray-700 mb-2">
                        Benefits
                    </label>

                    <textarea
                        id="benefits"
                        name="benefits"
                        rows="4"
                        placeholder="Enter ingredient benefits..."
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500
                               focus:border-emerald-500 outline-none
                               @error('benefits') border-red-500 @enderror">{{ old('benefits', $ingredient->benefits) }}</textarea>

                    @error('benefits')
                        <p class="text-sm text-red-600 mt-2">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

            </div>

            {{-- Actions --}}
            <div class="flex justify-end gap-3 mt-8 p-4
                        bg-gradient-to-r from-gray-50 via-white to-emerald-50
                        border border-gray-200 rounded-xl">

                <a href="{{ route('admin.ingredients.index') }}"
                   class="px-5 py-2.5 bg-gradient-to-r from-red-600 to-rose-500
                          text-white font-semibold rounded-lg shadow-md
                          hover:from-red-700 hover:to-rose-600
                          hover:shadow-lg active:scale-95 transition-all">
                    <i class="fas fa-times mr-2"></i>
                    Cancel
                </a>

                <button type="submit"
                        class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-green-500
                               text-white font-semibold rounded-lg shadow-md
                               hover:from-emerald-700 hover:to-green-600
                               hover:shadow-lg active:scale-95
                               focus:outline-none focus:ring-4 focus:ring-emerald-200
                               transition-all">
                    <i class="fas fa-save mr-2"></i>
                    Update Ingredient
                </button>

            </div>

        </form>
    </div>
</div>
@endsection
