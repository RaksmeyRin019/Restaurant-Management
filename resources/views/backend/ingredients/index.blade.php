
@extends('layouts.backend.app')

@section('title', 'Ingredient Management')

@section('content')
<div class="p-6 space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Ingredient Management
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Manage restaurant ingredients and their information.
            </p>
        </div>

        @can('ingredients.create')
            <a href="{{ route('admin.ingredients.create') }}"
               class="inline-flex items-center justify-center px-5 py-2.5
                      bg-gradient-to-r from-emerald-600 to-green-500
                      text-white font-semibold rounded-lg shadow-md
                      hover:from-emerald-700 hover:to-green-600
                      transition-all duration-200">
                <i class="fas fa-plus mr-2"></i>
                Add Ingredient
            </a>
        @endcan
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="p-4 rounded-lg bg-green-50 border border-green-200 text-green-700">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
            <i class="fas fa-exclamation-circle mr-2"></i>
            {{ session('error') }}
        </div>
    @endif

    {{-- Search --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
        <form method="GET"
              action="{{ route('admin.ingredients.index') }}"
              class="flex flex-col md:flex-row gap-3">

            <div class="flex-1">
                <label for="search"
                       class="block text-sm font-medium text-gray-700 mb-2">
                    Search Ingredients
                </label>

                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2
                              -translate-y-1/2 text-gray-400"></i>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Search by name, description or benefits..."
                        class="w-full pl-10 pr-4 py-2.5 border border-gray-300
                               rounded-lg focus:ring-2 focus:ring-emerald-500
                               focus:border-emerald-500 outline-none">
                </div>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="px-5 py-2.5 bg-emerald-600 text-white
                               rounded-lg font-semibold hover:bg-emerald-700
                               transition">
                    <i class="fas fa-search mr-1"></i>
                    Search
                </button>

                <a href="{{ route('admin.ingredients.index') }}"
                   class="px-5 py-2.5 bg-gray-100 text-gray-700
                          rounded-lg font-semibold hover:bg-gray-200
                          transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Ingredient Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">

        <div class="p-5 border-b border-gray-200 flex items-center justify-between">
            <h2 class="font-bold text-gray-800">
                <i class="fas fa-leaf text-emerald-600 mr-2"></i>
                Ingredient List
            </h2>

            <span class="text-sm text-gray-500">
                Total: {{ $ingredients->total() }} ingredients
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold
                                   text-gray-500 uppercase tracking-wider">
                            #
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold
                                   text-gray-500 uppercase tracking-wider">
                            Ingredient Name
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold
                                   text-gray-500 uppercase tracking-wider">
                            Description
                        </th>

                        <th class="px-6 py-4 text-left text-xs font-bold
                                   text-gray-500 uppercase tracking-wider">
                            Benefits
                        </th>

                        <th class="px-6 py-4 text-center text-xs font-bold
                                   text-gray-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="bg-white divide-y divide-gray-100">

                    @forelse($ingredients as $ingredient)
                        <tr class="hover:bg-gray-50 transition">

                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ $ingredients->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-800">
                                    {{ $ingredient->name }}
                                </div>
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $ingredient->description
                                    ? \Illuminate\Support\Str::limit($ingredient->description, 70)
                                    : '—' }}
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $ingredient->benefits
                                    ? \Illuminate\Support\Str::limit($ingredient->benefits, 70)
                                    : '—' }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    @can('view', $ingredient)
                                        <a href="{{ route('admin.ingredients.show', $ingredient->id) }}"
                                           title="View"
                                           class="p-2 text-blue-600 bg-blue-50
                                                  rounded-lg hover:bg-blue-100 transition">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endcan

                                    @can('update', $ingredient)
                                        <a href="{{ route('admin.ingredients.edit', $ingredient->id) }}"
                                           title="Edit"
                                           class="p-2 text-emerald-600 bg-emerald-50
                                                  rounded-lg hover:bg-emerald-100 transition">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan

                                    @can('delete', $ingredient)
                                        <form method="POST"
                                              action="{{ route('admin.ingredients.destroy', $ingredient->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this ingredient?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    title="Delete"
                                                    class="p-2 text-red-600 bg-red-50
                                                           rounded-lg hover:bg-red-100 transition">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-leaf text-4xl text-gray-300 mb-3"></i>

                                    <p class="text-gray-500 font-medium">
                                        No ingredients found.
                                    </p>

                                    <p class="text-sm text-gray-400 mt-1">
                                        Add your first ingredient to get started.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($ingredients->hasPages())
            <div class="p-5 border-t border-gray-200">
                {{ $ingredients->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
