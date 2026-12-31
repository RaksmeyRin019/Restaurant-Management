@extends('layouts.backend.app')

@section('title', 'Category Details')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Category Details</h1>
            <p class="mt-1 text-sm text-gray-500">
                View category information and related products.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.categories.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Back
            </a>

            @can('update', $category)
                <a href="{{ route('admin.categories.edit', $category->id) }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Edit Category
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-lg bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm lg:col-span-1">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">Category Image</h2>

            @if($category->image)
                <img
                    src="{{ asset('storage/' . $category->image) }}"
                    alt="{{ $category->name }}"
                    class="aspect-square w-full rounded-xl border border-gray-200 object-cover"
                >
            @else
                <div class="flex aspect-square w-full items-center justify-center rounded-xl bg-gray-100 text-sm text-gray-400">
                    No image available
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm lg:col-span-2">
            <h2 class="mb-5 text-lg font-semibold text-gray-900">Basic Information</h2>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <dt class="text-sm font-medium text-gray-500">Category Name</dt>
                    <dd class="mt-1 text-sm font-semibold text-gray-900">
                        {{ $category->name }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Parent Category</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $category->parent?->name ?? 'Root Category' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Sort Order</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $category->sort_order }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                    <dd class="mt-1">
                        @if($category->is_active)
                            <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                Active
                            </span>
                        @else
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                Inactive
                            </span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Products</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $category->products_count ?? $category->products()->count() }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Subcategories</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $category->children_count ?? $category->children()->count() }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-sm font-medium text-gray-500">Description</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-gray-700">
                        {{ $category->description ?: 'No description provided.' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Created At</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $category->created_at?->format('d M Y, h:i A') ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Last Updated</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        {{ $category->updated_at?->format('d M Y, h:i A') ?? '—' }}
                    </dd>
                </div>

            </dl>
        </div>
    </div>

    @if($category->children()->exists())
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-lg font-semibold text-gray-900">Subcategories</h2>
            </div>

            <div class="divide-y divide-gray-100">
                @foreach($category->children()->orderBy('sort_order')->orderBy('name')->get() as $child)
                    <div class="flex items-center justify-between gap-4 px-6 py-4">
                        <div>
                            <p class="font-medium text-gray-900">{{ $child->name }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $child->description ?: 'No description' }}
                            </p>
                        </div>

                        @can('view', $child)
                            <a href="{{ route('admin.categories.show', $child->id) }}"
                               class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                View
                            </a>
                        @endcan
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @can('delete', $category)
        <div class="flex justify-end">
            <form method="POST"
                  action="{{ route('admin.categories.destroy', $category->id) }}"
                  onsubmit="return confirm('Are you sure you want to delete this category?')">
                @csrf
                @method('DELETE')

                <button type="submit"
                        class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700">
                    Delete Category
                </button>
            </form>
        </div>
    @endcan

</div>
@endsection
