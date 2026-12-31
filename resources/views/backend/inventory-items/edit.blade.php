
@extends('layouts.backend.app')

@section('title', 'Edit Inventory Item')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div>
        <a href="{{ route('admin.inventory-items.index') }}"
           class="text-sm font-medium text-slate-500 hover:text-emerald-600">
            ← Back to Inventory Items
        </a>

        <h1 class="mt-3 text-2xl font-bold text-slate-800">
            Edit Inventory Item
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Update inventory item information.
        </p>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.inventory-items.update', $item->id) }}"
          class="space-y-6">

        @csrf
        @method('PUT')

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">

            <h2 class="text-lg font-semibold text-slate-800">
                Inventory Source
            </h2>

            @php
                $isIngredient = $item->ingredient_id !== null;
            @endphp

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Source Type
                </label>

                <select id="source_type"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="ingredient" @selected($isIngredient)>
                        Ingredient
                    </option>
                    <option value="product" @selected(!$isIngredient)>
                        Product Variation
                    </option>
                </select>
            </div>

            <div id="ingredient_section">
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Ingredient
                </label>

                <select name="ingredient_id"
                        id="ingredient_id"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    <option value="">Select Ingredient</option>

                    @foreach($ingredients as $ingredient)
                        <option value="{{ $ingredient->id }}"
                            @selected((string) old('ingredient_id', $item->ingredient_id) === (string) $ingredient->id)>
                            {{ $ingredient->name }} ({{ $ingredient->sku }})
                        </option>
                    @endforeach
                </select>

                @error('ingredient_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div id="product_section">
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Product Variation
                </label>

                <select name="product_variation_id"
                        id="product_variation_id"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    <option value="">Select Product Variation</option>

                    @foreach($productVariations as $variation)
                        <option value="{{ $variation->id }}"
                            @selected((string) old('product_variation_id', $item->product_variation_id) === (string) $variation->id)>
                            {{ $variation->product?->name }} - {{ $variation->name }}
                        </option>
                    @endforeach
                </select>

                @error('product_variation_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <p class="text-xs text-slate-500">
                Select only one source. Changing the source may affect inventory history,
                so existing stock and transaction records must be reviewed before this change.
            </p>

        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">

            <h2 class="text-lg font-semibold text-slate-800">
                Inventory Information
            </h2>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Inventory Item Name
                </label>

                <input type="text"
                       name="name"
                       value="{{ old('name', $item->name) }}"
                       maxlength="180"
                       required
                       class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:ring-emerald-500">

                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Unit
                </label>

                <select name="unit_id"
                        required
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    <option value="">Select Unit</option>

                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}"
                            @selected((string) old('unit_id', $item->unit_id) === (string) $unit->id)>
                            {{ $unit->name }} ({{ $unit->abbreviation }})
                        </option>
                    @endforeach
                </select>

                @error('unit_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="flex items-center gap-3">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           @checked((string) old('is_active', $item->is_active ? '1' : '0') === '1')
                           class="h-4 w-4 rounded border-slate-300 text-emerald-600">

                    <span class="text-sm font-medium text-slate-700">
                        Active Inventory Item
                    </span>
                </label>
            </div>

        </div>

        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('admin.inventory-items.index') }}"
               class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                Update Inventory Item
            </button>
        </div>

    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sourceType = document.getElementById('source_type');

        const ingredientSection = document.getElementById('ingredient_section');
        const productSection = document.getElementById('product_section');

        const ingredientSelect = document.getElementById('ingredient_id');
        const productSelect = document.getElementById('product_variation_id');

        function updateSourceFields() {
            if (sourceType.value === 'ingredient') {
                ingredientSection.classList.remove('hidden');
                productSection.classList.add('hidden');

                ingredientSelect.disabled = false;
                productSelect.disabled = true;
                productSelect.value = '';
            } else {
                ingredientSection.classList.add('hidden');
                productSection.classList.remove('hidden');

                ingredientSelect.disabled = true;
                productSelect.disabled = false;
                ingredientSelect.value = '';
            }
        }

        sourceType.addEventListener('change', updateSourceFields);

        updateSourceFields();
    });
</script>
@endsection
