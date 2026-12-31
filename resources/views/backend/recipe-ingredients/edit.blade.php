
@extends('layouts.backend.app')

@section('title', 'Edit Recipe Ingredient')
@section('page-heading', 'Edit Recipe Ingredient')

@section('content')

@php
    $ingredients = \App\Models\Ingredient::query()
        ->where(function ($query) use ($recipe, $ingredient) {
            $query->where(function ($subQuery) use ($recipe) {
                $subQuery->where(
                    'restaurant_id',
                    $recipe->product->restaurant_id
                )->where('status', 'active');
            })->orWhere('id', $ingredient->ingredient_id);
        })
        ->orderBy('name')
        ->get();

    $units = \App\Models\Unit::query()
        ->where(function ($query) use ($ingredient) {
            $query->where('is_active', true)
                ->orWhere('id', $ingredient->unit_id);
        })
        ->orderBy('name')
        ->get();
@endphp

<div class="mx-auto max-w-4xl space-y-6 px-5 py-8 sm:px-8">

    {{-- Header --}}
    <div>
        <a
            href="{{ route('admin.recipes.ingredients.index', $recipe) }}"
            class="text-sm font-medium text-slate-500 hover:text-emerald-600"
        >
            ← Back to Ingredients
        </a>

        <h1 class="mt-3 text-2xl font-bold text-slate-900">
            Edit Recipe Ingredient
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Update ingredient information for {{ $recipe->name }}
        </p>
    </div>

    {{-- Recipe Information --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <p class="text-xs text-slate-400">Product</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $recipe->product->name ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Recipe Version</p>
                <p class="mt-1 font-semibold text-slate-800">
                    v{{ $recipe->version }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Status</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ ucfirst($recipe->status) }}
                </p>
            </div>
        </div>
    </div>

    {{-- Form --}}
    <form
        method="POST"
        action="{{ route('admin.recipes.ingredients.update', [$recipe, $ingredient]) }}"
        class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6"
    >
        @csrf
        @method('PUT')

        {{-- Ingredient --}}
        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-700">
                Ingredient <span class="text-rose-500">*</span>
            </label>

            <select
                name="ingredient_id"
                required
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
            >
                @foreach($ingredients as $item)
                    <option
                        value="{{ $item->id }}"
                        @selected(old('ingredient_id', $ingredient->ingredient_id) == $item->id)
                    >
                        {{ $item->name }} ({{ $item->sku }})
                    </option>
                @endforeach
            </select>

            @error('ingredient_id')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Quantity and Unit --}}
        <div class="grid gap-5 sm:grid-cols-2">

            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                    Quantity <span class="text-rose-500">*</span>
                </label>

                <input
                    type="number"
                    name="quantity"
                    value="{{ old('quantity', $ingredient->quantity) }}"
                    step="0.0001"
                    min="0.0001"
                    required
                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                >

                @error('quantity')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-slate-700">
                    Unit <span class="text-rose-500">*</span>
                </label>

                <select
                    name="unit_id"
                    required
                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
                >
                    @foreach($units as $unit)
                        <option
                            value="{{ $unit->id }}"
                            @selected(old('unit_id', $ingredient->unit_id) == $unit->id)
                        >
                            {{ $unit->name }} ({{ $unit->abbreviation }})
                        </option>
                    @endforeach
                </select>

                @error('unit_id')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

        </div>

        {{-- Wastage --}}
        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-700">
                Wastage Percentage (%)
            </label>

            <input
                type="number"
                name="wastage_percentage"
                value="{{ old('wastage_percentage', $ingredient->wastage_percentage) }}"
                step="0.0001"
                min="0"
                max="100"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
            >

            @error('wastage_percentage')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Notes --}}
        <div>
            <label class="mb-2 block text-sm font-semibold text-slate-700">
                Notes
            </label>

            <textarea
                name="notes"
                rows="3"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100"
            >{{ old('notes', $ingredient->notes) }}</textarea>

            @error('notes')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Actions --}}
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">

            <a
                href="{{ route('admin.recipes.ingredients.index', $recipe) }}"
                class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700"
            >
                Update Ingredient
            </button>

        </div>

    </form>

</div>
@endsection
