@extends('layouts.backend.app')

@section('title', 'Warehouse Management')
@section('page-heading', 'Warehouse Management')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div>
        <a href="{{ route('admin.warehouses.index') }}"
           class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
            ← Back to Warehouses
        </a>

        <h1 class="mt-3 text-2xl font-bold text-gray-900">
            Create Warehouse
        </h1>

        <p class="mt-1 text-sm text-gray-500">
            Add a new warehouse to one of your branches.
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.warehouses.store') }}"
          class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        @csrf

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            {{-- Branch --}}
            <div class="md:col-span-2">
                <label for="branch_id"
                       class="mb-2 block text-sm font-medium text-gray-700">
                    Branch <span class="text-red-500">*</span>
                </label>

                <select name="branch_id"
                        id="branch_id"
                        required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                    <option value="">Select Branch</option>

                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected(old('branch_id') == $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>

                @error('branch_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Warehouse Name --}}
            <div>
                <label for="name"
                       class="mb-2 block text-sm font-medium text-gray-700">
                    Warehouse Name <span class="text-red-500">*</span>
                </label>

                <input type="text"
                       name="name"
                       id="name"
                       value="{{ old('name') }}"
                       maxlength="255"
                       required
                       placeholder="e.g. Main Kitchen Store"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Warehouse Code --}}
            <div>
                <label for="warehouse_code"
                       class="mb-2 block text-sm font-medium text-gray-700">
                    Warehouse Code <span class="text-red-500">*</span>
                </label>

                <input type="text"
                       name="warehouse_code"
                       id="warehouse_code"
                       value="{{ old('warehouse_code') }}"
                       maxlength="30"
                       required
                       placeholder="e.g. WH-MAIN-001"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm uppercase focus:border-indigo-500 focus:ring-indigo-500">

                @error('warehouse_code')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Warehouse Type --}}
            <div>
                <label for="warehouse_type"
                       class="mb-2 block text-sm font-medium text-gray-700">
                    Warehouse Type <span class="text-red-500">*</span>
                </label>

                <select name="warehouse_type"
                        id="warehouse_type"
                        required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                    <option value="general" @selected(old('warehouse_type', 'general') === 'general')>
                        General
                    </option>

                    <option value="kitchen" @selected(old('warehouse_type') === 'kitchen')>
                        Kitchen
                    </option>

                    <option value="freezer" @selected(old('warehouse_type') === 'freezer')>
                        Freezer
                    </option>

                    <option value="dry_storage" @selected(old('warehouse_type') === 'dry_storage')>
                        Dry Storage
                    </option>

                    <option value="beverage" @selected(old('warehouse_type') === 'beverage')>
                        Beverage
                    </option>
                </select>

                @error('warehouse_type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Status --}}
            <div>
                <label for="status"
                       class="mb-2 block text-sm font-medium text-gray-700">
                    Status <span class="text-red-500">*</span>
                </label>

                <select name="status"
                        id="status"
                        required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                    <option value="active" @selected(old('status', 'active') === 'active')>
                        Active
                    </option>

                    <option value="inactive" @selected(old('status') === 'inactive')>
                        Inactive
                    </option>
                </select>

                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Description --}}
            <div class="md:col-span-2">
                <label for="description"
                       class="mb-2 block text-sm font-medium text-gray-700">
                    Description
                </label>

                <textarea name="description"
                          id="description"
                          rows="4"
                          placeholder="Enter warehouse description..."
                          class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description') }}</textarea>

                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Default Warehouse --}}
            <div class="md:col-span-2">
                <label class="flex items-start gap-3 rounded-lg border border-gray-200 p-4">
                    <input type="checkbox"
                           name="is_default"
                           value="1"
                           @checked(old('is_default'))
                           class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">

                    <span>
                        <span class="block text-sm font-medium text-gray-900">
                            Set as Default Warehouse
                        </span>

                        <span class="mt-1 block text-xs text-gray-500">
                            This warehouse will become the default warehouse for the selected branch.
                        </span>
                    </span>
                </label>

                @error('is_default')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-200 pt-5 sm:flex-row">

            <a href="{{ route('admin.warehouses.index') }}"
               class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Create Warehouse
            </button>

        </div>

    </form>
</div>
@endsection
