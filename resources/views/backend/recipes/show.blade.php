
@extends('layouts.backend.app')

@section('title', 'Recipe Details')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="mb-2 flex items-center gap-2 text-sm text-gray-500">
                <a href="{{ route('admin.recipes.index') }}"
                   class="hover:text-indigo-600">
                    Recipes
                </a>
                <span>/</span>
                <span>Details</span>
            </div>

            <h1 class="text-2xl font-bold text-gray-800">
                {{ $recipe->name }}
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Recipe ID: {{ $recipe->id }}
                <span class="mx-1">|</span>
                Version V{{ $recipe->version }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            @can('recipes.update', $recipe)
                @if ($recipe->status !== 'active')
                    <a href="{{ route('admin.recipes.edit', $recipe->id) }}"
                       class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Edit Recipe
                    </a>
                @endif
            @endcan

            @can('recipes.create')
                <form method="POST"
                      action="{{ route('admin.recipes.new-version', $recipe->id) }}"
                      onsubmit="return confirm('Create a new version of this recipe?')">
                    @csrf

                    <button type="submit"
                            class="rounded-lg border border-purple-300 px-4 py-2 text-sm font-semibold text-purple-700 hover:bg-purple-50">
                        + New Version
                    </button>
                </form>
            @endcan

        </div>
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Recipe Information --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-800">
                Recipe Information
            </h2>

            @if ($recipe->status === 'active')
                <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                    Active
                </span>
            @elseif ($recipe->status === 'draft')
                <span class="rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700">
                    Draft
                </span>
            @else
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                    Inactive
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">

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

            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Yield Quantity
                </p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $recipe->yield_quantity }}
                    {{ $recipe->yieldUnit?->abbreviation ?? '' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Created At
                </p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $recipe->created_at?->format('d M Y H:i') }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase text-gray-500">
                    Updated At
                </p>
                <p class="mt-1 font-semibold text-gray-800">
                    {{ $recipe->updated_at?->format('d M Y H:i') }}
                </p>
            </div>

            @if ($recipe->notes)
                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="text-xs font-medium uppercase text-gray-500">
                        Notes
                    </p>
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700">
                        {{ $recipe->notes }}
                    </p>
                </div>
            @endif

        </div>
    </div>

    {{-- Recipe Ingredients --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="font-semibold text-gray-800">
                    Recipe Ingredients
                </h2>

                <p class="mt-1 text-xs text-gray-500">
                    {{ $recipe->ingredients->count() }} ingredients
                </p>
            </div>

            @can('recipe_ingredients.create')
                @if ($recipe->status !== 'active')
                    <a href="{{ route('admin.recipes.ingredients.create', $recipe->id) }}"
                       class="rounded-lg bg-indigo-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-indigo-700">
                        + Add Ingredient
                    </a>
                @endif
            @endcan

        </div>

        <div class="overflow-x-auto">

            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Ingredient
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Quantity
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Unit
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Wastage %
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Required Quantity
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Notes
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse ($recipe->ingredients as $recipeIngredient)

                        @php
                            $requiredQuantity = (float) $recipeIngredient->quantity
                                * (1 + ((float) $recipeIngredient->wastage_percentage / 100));
                        @endphp

                        <tr class="hover:bg-gray-50">

                            <td class="whitespace-nowrap px-5 py-4">
                                <p class="font-medium text-gray-800">
                                    {{ $recipeIngredient->ingredient?->name ?? 'N/A' }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    SKU: {{ $recipeIngredient->ingredient?->sku ?? 'N/A' }}
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ number_format((float) $recipeIngredient->quantity, 4) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $recipeIngredient->unit?->abbreviation ?? 'N/A' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ number_format((float) $recipeIngredient->wastage_percentage, 2) }}%
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-gray-800">
                                {{ number_format($requiredQuantity, 4) }}
                                {{ $recipeIngredient->unit?->abbreviation ?? '' }}
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ $recipeIngredient->notes ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">

                                <div class="flex justify-end gap-2">

                                    @can('recipe_ingredients.update')
                                        @if ($recipe->status !== 'active')
                                            <a href="{{ route('admin.recipes.ingredients.edit', [$recipe->id, $recipeIngredient->id]) }}"
                                               class="rounded-md px-2 py-1 text-sm text-indigo-600 hover:bg-indigo-50">
                                                Edit
                                            </a>
                                        @endif
                                    @endcan

                                    @can('recipe_ingredients.delete')
                                        @if ($recipe->status !== 'active')
                                            <form method="POST"
                                                  action="{{ route('admin.recipes.ingredients.destroy', [$recipe->id, $recipeIngredient->id]) }}"
                                                  onsubmit="return confirm('Remove this ingredient from recipe?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="rounded-md px-2 py-1 text-sm text-red-600 hover:bg-red-50">
                                                    Delete
                                                </button>

                                            </form>
                                        @endif
                                    @endcan

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7"
                                class="px-5 py-12 text-center text-sm text-gray-500">
                                No ingredients added to this recipe yet.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    {{-- Recipe Status Actions --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

        <h2 class="mb-4 font-semibold text-gray-800">
            Recipe Status Management
        </h2>

        <div class="flex flex-wrap gap-3">

            @can('recipes.update', $recipe)

                @if ($recipe->status !== 'active')

                    <form method="POST"
                          action="{{ route('admin.recipes.activate', $recipe->id) }}"
                          onsubmit="return confirm('Activate this recipe? Other active recipe versions for the same product and branch will become inactive.')">

                        @csrf

                        <button type="submit"
                                @disabled($recipe->ingredients->isEmpty())
                                class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50">
                            Activate Recipe
                        </button>

                    </form>

                @else

                    <form method="POST"
                          action="{{ route('admin.recipes.deactivate', $recipe->id) }}"
                          onsubmit="return confirm('Deactivate this recipe?')">

                        @csrf

                        <button type="submit"
                                class="rounded-lg bg-yellow-500 px-4 py-2 text-sm font-semibold text-white hover:bg-yellow-600">
                            Deactivate Recipe
                        </button>

                    </form>

                @endif

            @endcan

            @can('recipes.delete', $recipe)
                @if ($recipe->status !== 'active' && $recipe->ingredients->isEmpty())

                    <form method="POST"
                          action="{{ route('admin.recipes.destroy', $recipe->id) }}"
                          onsubmit="return confirm('Are you sure you want to delete this recipe?')">

                        @csrf
                        @method('DELETE')

                        <button type="submit"
                                class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">
                            Delete Recipe
                        </button>

                    </form>

                @endif
            @endcan

        </div>

        @if ($recipe->ingredients->isEmpty())
            <p class="mt-3 text-xs text-yellow-600">
                Add at least one ingredient before activating this recipe.
            </p>
        @endif

    </div>

    {{-- Footer --}}
    <div>
        <a href="{{ route('admin.recipes.index') }}"
           class="inline-flex items-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            ← Back to Recipes
        </a>
    </div>

</div>
@endsection
