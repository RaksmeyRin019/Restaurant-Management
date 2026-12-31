@extends('layouts.backend.app')

@section('title', 'Recipe Management')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Recipe Management
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage product recipes, ingredients and versions.
            </p>
        </div>

        @can('recipes.create')
            <a href="{{ route('admin.recipes.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                + Add Recipe
            </a>
        @endcan
    </div>

    {{-- Search and Filters --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('admin.recipes.index') }}"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Recipe or product name"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Product ID
                </label>
                <input type="number"
                       name="product_id"
                       value="{{ request('product_id') }}"
                       min="1"
                       placeholder="Product ID"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Branch ID
                </label>
                <input type="number"
                       name="branch_id"
                       value="{{ request('branch_id') }}"
                       min="1"
                       placeholder="Branch ID (leave empty for all)"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">
                    Status
                </label>
                <select name="status"
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Status</option>
                    <option value="draft" @selected(request('status') === 'draft')>
                        Draft
                    </option>
                    <option value="active" @selected(request('status') === 'active')>
                        Active
                    </option>
                    <option value="inactive" @selected(request('status') === 'inactive')>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
                <button type="submit"
                        class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900">
                    Filter
                </button>

                <a href="{{ route('admin.recipes.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Recipe Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Recipes
                <span class="ml-1 text-sm font-normal text-gray-500">
                    ({{ $recipes->total() }})
                </span>
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Recipe
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Product
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Branch
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Version
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Yield
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Ingredients
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse ($recipes as $recipe)
                        <tr class="hover:bg-gray-50">

                            <td class="whitespace-nowrap px-5 py-4">
                                <div>
                                    <p class="font-medium text-gray-800">
                                        {{ $recipe->name }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        ID: {{ $recipe->id }}
                                    </p>
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $recipe->product?->name ?? 'N/A' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $recipe->branch?->name ?? 'Central Recipe' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="rounded-full bg-purple-50 px-2.5 py-1 text-xs font-medium text-purple-700">
                                    V{{ $recipe->version }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $recipe->yield_quantity }}
                                {{ $recipe->yieldUnit?->abbreviation ?? '' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $recipe->ingredients_count ?? $recipe->ingredients->count() }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if ($recipe->status === 'active')
                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                        Active
                                    </span>
                                @elseif ($recipe->status === 'draft')
                                    <span class="rounded-full bg-yellow-50 px-2.5 py-1 text-xs font-medium text-yellow-700">
                                        Draft
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="flex justify-end gap-2">

                                    @can('recipes.view')
                                        <a href="{{ route('admin.recipes.show', $recipe->id) }}"
                                           class="rounded-md px-2 py-1 text-sm text-blue-600 hover:bg-blue-50">
                                            View
                                        </a>
                                    @endcan

                                    @can('recipes.update')
                                        @if ($recipe->status !== 'active')
                                            <a href="{{ route('admin.recipes.edit', $recipe->id) }}"
                                               class="rounded-md px-2 py-1 text-sm text-indigo-600 hover:bg-indigo-50">
                                                Edit
                                            </a>
                                        @endif
                                    @endcan

                                    @can('recipes.delete')
                                        @if ($recipe->status !== 'active')
                                            <form method="POST"
                                                  action="{{ route('admin.recipes.destroy', $recipe->id) }}"
                                                  onsubmit="return confirm('Are you sure you want to delete this recipe?')">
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
                            <td colspan="8"
                                class="px-5 py-12 text-center text-sm text-gray-500">
                                No recipes found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="border-t border-gray-200 px-5 py-4">
            {{ $recipes->links() }}
        </div>

    </div>
</div>
@endsection
