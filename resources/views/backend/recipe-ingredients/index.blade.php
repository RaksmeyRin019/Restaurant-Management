@extends('layouts.backend.app')

@section('title', 'Recipe Ingredients')
@section('page-heading', 'Recipe Ingredients')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-5 py-8 sm:px-8">

    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                Recipe Ingredients
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Manage ingredients for {{ $recipe->name }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a
                href="{{ route('admin.recipes.show', $recipe) }}"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50"
            >
                Back to Recipe
            </a>

            @if($recipe->status !== 'active')
                <a
                    href="{{ route('admin.recipes.ingredients.create', $recipe) }}"
                    class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700"
                >
                    + Add Ingredient
                </a>
            @endif
        </div>
    </div>

    {{-- Recipe Information --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase text-slate-400">Product</p>
            <p class="mt-2 font-semibold text-slate-900">
                {{ $recipe->product->name ?? '-' }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase text-slate-400">Version</p>
            <p class="mt-2 font-semibold text-slate-900">
                v{{ $recipe->version }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase text-slate-400">Status</p>
            <p class="mt-2 font-semibold text-slate-900">
                {{ ucfirst($recipe->status) }}
            </p>
        </div>
    </div>

    {{-- Ingredients Table --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">

        <div class="border-b border-slate-100 px-6 py-5">
            <h2 class="font-semibold text-slate-900">
                Ingredient List
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                {{ $ingredients->count() }} ingredient(s)
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">

                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-6 py-4">#</th>
                        <th class="px-6 py-4">Ingredient</th>
                        <th class="px-6 py-4">SKU</th>
                        <th class="px-6 py-4">Quantity</th>
                        <th class="px-6 py-4">Wastage</th>
                        <th class="px-6 py-4">Required Qty</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($ingredients as $index => $item)

                        @php
                            $quantity = (float) $item->quantity;
                            $wastage = (float) $item->wastage_percentage;

                            $requiredQuantity = $quantity * (1 + ($wastage / 100));
                        @endphp

                        <tr class="hover:bg-slate-50/70">

                            <td class="px-6 py-4 text-slate-500">
                                {{ $index + 1 }}
                            </td>

                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-900">
                                    {{ $item->ingredient->name ?? '-' }}
                                </p>

                                @if($item->notes)
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $item->notes }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-slate-500">
                                {{ $item->ingredient->sku ?? '-' }}
                            </td>

                            <td class="px-6 py-4 font-medium text-slate-700">
                                {{ number_format($quantity, 4) }}
                                {{ $item->unit->abbreviation ?? '' }}
                            </td>

                            <td class="px-6 py-4 text-slate-600">
                                {{ number_format($wastage, 2) }}%
                            </td>

                            <td class="px-6 py-4 font-semibold text-emerald-700">
                                {{ number_format($requiredQuantity, 4) }}
                                {{ $item->ingredient->unit->abbreviation ?? '' }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-2">

                                    @if($recipe->status !== 'active')
                                        <a
                                            href="{{ route('admin.recipes.ingredients.edit', [$recipe, $item]) }}"
                                            class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.recipes.ingredients.destroy', [$recipe, $item]) }}"
                                            onsubmit="return confirm('Are you sure you want to remove this ingredient?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">
                                            Read only
                                        </span>
                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="font-semibold text-slate-700">
                                    No ingredients added yet.
                                </p>

                                <p class="mt-1 text-sm text-slate-400">
                                    Start by adding ingredients to this recipe.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

    </div>

</div>
@endsection
