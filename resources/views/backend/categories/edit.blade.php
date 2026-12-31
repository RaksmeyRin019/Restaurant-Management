@extends('layouts.backend.app')

@section('title', 'Edit Category')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Edit Category</h1>
        <p class="mt-1 text-sm text-gray-500">
            Update category information and settings.
        </p>
    </div>

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        <form method="POST"
              action="{{ route('admin.categories.update', $category->id) }}"
              enctype="multipart/form-data"
              class="space-y-6">

            @csrf
            @method('PUT')

            <div>
                <label for="name" class="mb-1 block text-sm font-medium text-gray-700">
                    Category Name <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $category->name) }}"
                    required
                    maxlength="150"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >

                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="parent_id" class="mb-1 block text-sm font-medium text-gray-700">
                    Parent Category
                </label>

                <select
                    id="parent_id"
                    name="parent_id"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">Root Category (No Parent)</option>

                    @foreach($parentCategories as $parent)
                        <option
                            value="{{ $parent->id }}"
                            @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)
                        >
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </select>

                @error('parent_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-medium text-gray-700">
                    Description
                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >{{ old('description', $category->description) }}</textarea>

                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700">
                    Current Image
                </label>

                @if($category->image)
                    <img
                        src="{{ asset('storage/' . $category->image) }}"
                        alt="{{ $category->name }}"
                        class="mb-3 h-36 w-36 rounded-lg border border-gray-200 object-cover"
                    >
                @else
                    <div class="mb-3 flex h-36 w-36 items-center justify-center rounded-lg bg-gray-100 text-sm text-gray-400">
                        No image
                    </div>
                @endif

                <label for="image" class="mb-1 block text-sm font-medium text-gray-700">
                    Replace Image
                </label>

                <input
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp"
                    class="block w-full rounded-lg border border-gray-300 text-sm text-gray-700 file:mr-4 file:rounded-l-lg file:border-0 file:bg-gray-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-200"
                >

                <p class="mt-1 text-xs text-gray-500">
                    JPG, JPEG, PNG or WEBP. Maximum size: 2 MB.
                    Leave empty to keep the current image.
                </p>

                @error('image')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <div class="mt-4 hidden" id="image-preview-wrapper">
                    <p class="mb-2 text-sm font-medium text-gray-700">New Image Preview</p>
                    <img
                        id="image-preview"
                        src=""
                        alt="New category preview"
                        class="h-36 w-36 rounded-lg border border-gray-200 object-cover"
                    >
                </div>
            </div>

            <div>
                <label for="sort_order" class="mb-1 block text-sm font-medium text-gray-700">
                    Sort Order
                </label>

                <input
                    type="number"
                    id="sort_order"
                    name="sort_order"
                    value="{{ old('sort_order', $category->sort_order) }}"
                    min="0"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >

                @error('sort_order')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="is_active" class="mb-1 block text-sm font-medium text-gray-700">
                    Status <span class="text-red-500">*</span>
                </label>

                <select
                    id="is_active"
                    name="is_active"
                    required
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="1" @selected((string) old('is_active', (int) $category->is_active) === '1')>
                        Active
                    </option>
                    <option value="0" @selected((string) old('is_active', (int) $category->is_active) === '0')>
                        Inactive
                    </option>
                </select>

                @error('is_active')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.categories.index') }}"
                   class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>

                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Update Category
                </button>
            </div>

        </form>
    </div>
</div>

<script>
    document.getElementById('image')?.addEventListener('change', function (event) {
        const file = event.target.files[0];
        const wrapper = document.getElementById('image-preview-wrapper');
        const preview = document.getElementById('image-preview');

        if (!file) {
            wrapper.classList.add('hidden');
            preview.src = '';
            return;
        }

        if (!file.type.startsWith('image/')) {
            wrapper.classList.add('hidden');
            preview.src = '';
            return;
        }

        preview.src = URL.createObjectURL(file);
        wrapper.classList.remove('hidden');
    });
</script>
@endsection
