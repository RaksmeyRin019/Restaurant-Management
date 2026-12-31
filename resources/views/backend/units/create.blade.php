
@extends('layouts.backend.app')

@section('title', 'Create Unit')

@section('content')
<div class="p-6 space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Create Unit</h1>
            <p class="text-sm text-gray-500 mt-1">
                Add a new measurement unit.
            </p>
        </div>

        <a href="{{ route('admin.units.index') }}"
           class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
            Back to Units
        </a>
    </div>

    <div class="max-w-3xl bg-white rounded-xl border border-gray-200 shadow-sm p-6">

        @if($errors->any())
            <div class="mb-5 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.units.store') }}" method="POST">
            @csrf

            <div class="space-y-5">

                <div>
                    <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">
                        Unit Name <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        maxlength="100"
                        required
                        placeholder="e.g. Kilogram"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    >
                    @error('name')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="abbreviation" class="block text-sm font-semibold text-gray-700 mb-2">
                        Abbreviation <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        id="abbreviation"
                        name="abbreviation"
                        value="{{ old('abbreviation') }}"
                        maxlength="20"
                        required
                        placeholder="e.g. kg"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    >
                    @error('abbreviation')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="unit_type" class="block text-sm font-semibold text-gray-700 mb-2">
                        Unit Type <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        id="unit_type"
                        name="unit_type"
                        value="{{ old('unit_type') }}"
                        maxlength="30"
                        required
                        placeholder="e.g. weight, volume, quantity"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none"
                    >
                    @error('unit_type')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror

                    <p class="text-xs text-gray-500 mt-1">
                        Use the same unit type for units that can be converted between each other.
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Status
                    </label>

                    <label class="inline-flex items-center gap-3 cursor-pointer">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            {{ old('is_active', '1') == '1' ? 'checked' : '' }}
                            class="w-4 h-4 text-emerald-600 border-gray-300 rounded
                                   focus:ring-emerald-500"
                        >
                        <span class="text-sm text-gray-700">Active</span>
                    </label>
                </div>

            </div>

            <div class="flex justify-end gap-3 mt-8 pt-5 border-t border-gray-200">

                <a href="{{ route('admin.units.index') }}"
                   class="px-5 py-2.5 bg-gray-100 text-gray-700 font-semibold
                          rounded-lg hover:bg-gray-200 transition">
                    Cancel
                </a>

                <button type="submit"
                        class="px-5 py-2.5 bg-emerald-600 text-white font-semibold
                               rounded-lg hover:bg-emerald-700 transition">
                    <i class="fas fa-save mr-2"></i>
                    Save Unit
                </button>

            </div>
        </form>
    </div>
</div>
@endsection
