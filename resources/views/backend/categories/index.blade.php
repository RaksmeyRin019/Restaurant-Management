@extends('layouts.backend.app')

@section('title', 'Category Management')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Category Management</h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage product categories and subcategories.
            </p>
        </div>

        @can('create', App\Models\Category::class)
            <a href="{{ route('admin.categories.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Add Category
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="rounded-lg bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('admin.categories.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div>
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Category name or description..."
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label for="is_active" class="mb-1 block text-sm font-medium text-gray-700">
                    Status
                </label>
                <select
                    id="is_active"
                    name="is_active"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All statuses</option>
                    <option value="1" @selected(($filters['is_active'] ?? '') === '1')>
                        Active
                    </option>
                    <option value="0" @selected(($filters['is_active'] ?? '') === '0')>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Filter
                </button>

                <a href="{{ route('admin.categories.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Category
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                            Parent Category
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase text-gray-500">
                            Products
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase text-gray-500">
                            Subcategories
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase text-gray-500">
                            Sort Order
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase text-gray-500">
                            Status
                        </th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($categories as $category)
                        <tr class="hover:bg-gray-50">

                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if($category->image)
                                        <img
                                            src="{{ asset('storage/' . $category->image) }}"
                                            alt="{{ $category->name }}"
                                            class="h-11 w-11 rounded-lg border border-gray-200 object-cover"
                                        >
                                    @else
                                        <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-gray-100 text-xs font-semibold text-gray-400">
                                            N/A
                                        </div>
                                    @endif

                                    <div>
                                        <div class="font-semibold text-gray-900">
                                            {{ $category->name }}
                                        </div>
                                        <div class="max-w-xs truncate text-xs text-gray-500">
                                            {{ $category->description ?: 'No description' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $category->parent?->name ?? 'Root Category' }}
                            </td>

                            <td class="px-6 py-4 text-center text-sm text-gray-600">
                                {{ $category->products_count ?? 0 }}
                            </td>

                            <td class="px-6 py-4 text-center text-sm text-gray-600">
                                {{ $category->children_count ?? 0 }}
                            </td>

                            <td class="px-6 py-4 text-center text-sm text-gray-600">
                                {{ $category->sort_order }}
                            </td>

                            <td class="px-6 py-4 text-center">
                                @if($category->is_active)
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <div class="flex justify-end gap-3">
                                    @can('view', $category)
                                        <a href="{{ route('admin.categories.show', $category->id) }}"
                                           class="font-medium text-indigo-600 hover:text-indigo-800">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $category)
                                        <a href="{{ route('admin.categories.edit', $category->id) }}"
                                           class="font-medium text-blue-600 hover:text-blue-800">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $category)
                                        <form method="POST"
                                              action="{{ route('admin.categories.destroy', $category->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this category?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="font-medium text-red-600 hover:text-red-800">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500">
                                No categories found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-gray-200 px-6 py-4">
            {{ $categories->withQueryString()->links() }}
        </div>
    </div>

</div>
@endsection
