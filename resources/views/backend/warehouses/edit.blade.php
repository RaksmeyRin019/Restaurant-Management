
@extends('layouts.backend.app')

@section('title', 'Edit Warehouse')

@section('content')
<div class="container mx-auto px-4 py-6">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Edit Warehouse
            </h1>
            <p class="text-sm text-gray-500">
                Update warehouse information
            </p>
        </div>

        <a href="{{ route('admin.warehouses.index') }}"
           class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
            Back
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">

        <form action="{{ route('admin.warehouses.update', $warehouse->id) }}"
              method="POST">

            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Branch --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Branch <span class="text-red-500">*</span>
                    </label>

                    <select name="branch_id"
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            required>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}"
                                {{ old('branch_id', $warehouse->branch_id) == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('branch_id')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Warehouse Name --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Warehouse Name <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="name"
                           value="{{ old('name', $warehouse->name) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                           required>

                    @error('name')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Warehouse Code --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Warehouse Code <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                           name="warehouse_code"
                           value="{{ old('warehouse_code', $warehouse->warehouse_code) }}"
                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                           required>

                    @error('warehouse_code')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Warehouse Type --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Warehouse Type <span class="text-red-500">*</span>
                    </label>

                    <select name="warehouse_type"
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            required>
                        @foreach([
                            'general' => 'General',
                            'kitchen' => 'Kitchen',
                            'freezer' => 'Freezer',
                            'dry_storage' => 'Dry Storage',
                            'beverage' => 'Beverage'
                        ] as $value => $label)
                            <option value="{{ $value }}"
                                {{ old('warehouse_type', $warehouse->warehouse_type) === $value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    @error('warehouse_type')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Description
                    </label>

                    <textarea name="description"
                              rows="4"
                              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('description', $warehouse->description) }}</textarea>

                    @error('description')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Is Default --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Default Warehouse
                    </label>

                    <select name="is_default"
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        <option value="0"
                            {{ (string) old('is_default', (int) $warehouse->is_default) === '0' ? 'selected' : '' }}>
                            No
                        </option>
                        <option value="1"
                            {{ (string) old('is_default', (int) $warehouse->is_default) === '1' ? 'selected' : '' }}>
                            Yes
                        </option>
                    </select>

                    @error('is_default')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Status --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Status <span class="text-red-500">*</span>
                    </label>

                    <select name="status"
                            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            required>
                        <option value="active"
                            {{ old('status', $warehouse->status) === 'active' ? 'selected' : '' }}>
                            Active
                        </option>

                        <option value="inactive"
                            {{ old('status', $warehouse->status) === 'inactive' ? 'selected' : '' }}>
                            Inactive
                        </option>
                    </select>

                    @error('status')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="flex justify-end gap-3 mt-8 p-4
                        bg-gradient-to-r from-gray-50 via-white to-emerald-50
                        border border-gray-200 rounded-xl">
                <a href="{{ route('admin.warehouses.index') }}"
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    <i class="fas fa-times mr-2"></i>
                    Cancel
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-emerald-500 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-600">
                    <i class="fas fa-save mr-2"></i>
                    Update Warehouse
                </button>

            </div>

        </form>
    </div>
</div>
@endsection
