
@extends('layouts.backend.app')

@section('title', 'Create Unit Conversion')

@section('content')
<div class="p-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Create Unit Conversion
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Define how one measurement unit converts into another.
            </p>
        </div>

        <a href="{{ route('admin.unit-conversions.index') }}"
           class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to Conversions
        </a>
    </div>

    {{-- Form --}}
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

        <form action="{{ route('admin.unit-conversions.store') }}" method="POST">
            @csrf

            <div class="space-y-6">

                {{-- From Unit --}}
                <div>
                    <label for="from_unit_id"
                           class="block text-sm font-semibold text-gray-700 mb-2">
                        From Unit <span class="text-red-500">*</span>
                    </label>

                    <select
                        id="from_unit_id"
                        name="from_unit_id"
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500 outline-none">

                        <option value="">Select source unit</option>

                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}"
                                {{ old('from_unit_id') == $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }} ({{ $unit->abbreviation }})
                                — {{ $unit->unit_type }}
                            </option>
                        @endforeach
                    </select>

                    @error('from_unit_id')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Conversion Factor --}}
                <div>
                    <label for="conversion_factor"
                           class="block text-sm font-semibold text-gray-700 mb-2">
                        Conversion Factor <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="number"
                        id="conversion_factor"
                        name="conversion_factor"
                        value="{{ old('conversion_factor') }}"
                        min="0.00000001"
                        max="999999999999.99999999"
                        step="0.00000001"
                        required
                        placeholder="e.g. 1000"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500 outline-none">

                    @error('conversion_factor')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror

                    <p class="text-xs text-gray-500 mt-1">
                        The factor multiplies the source quantity to produce the target quantity.
                    </p>
                </div>

                {{-- To Unit --}}
                <div>
                    <label for="to_unit_id"
                           class="block text-sm font-semibold text-gray-700 mb-2">
                        To Unit <span class="text-red-500">*</span>
                    </label>

                    <select
                        id="to_unit_id"
                        name="to_unit_id"
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg
                               focus:ring-2 focus:ring-emerald-500 outline-none">

                        <option value="">Select target unit</option>

                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}"
                                {{ old('to_unit_id') == $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }} ({{ $unit->abbreviation }})
                                — {{ $unit->unit_type }}
                            </option>
                        @endforeach
                    </select>

                    @error('to_unit_id')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Example --}}
                <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex items-start gap-3">
                        <i class="fas fa-info-circle text-blue-600 mt-1"></i>

                        <div>
                            <p class="font-semibold text-blue-800">
                                Conversion Example
                            </p>

                            <p class="text-sm text-blue-700 mt-1">
                                If 1 Kilogram converts to 1000 Grams,
                                enter 1000 as the conversion factor.
                            </p>

                            <p class="text-sm text-blue-700 mt-2">
                                Formula: Target Quantity = Source Quantity × Conversion Factor
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Actions --}}
            <div class="flex justify-end gap-3 mt-8 pt-5 border-t border-gray-200">

                <a href="{{ route('admin.unit-conversions.index') }}"
                   class="px-5 py-2.5 bg-gray-100 text-gray-700 font-semibold
                          rounded-lg hover:bg-gray-200 transition">
                    Cancel
                </a>

                <button type="submit"
                        class="px-5 py-2.5 bg-emerald-600 text-white font-semibold
                               rounded-lg hover:bg-emerald-700 transition">
                    <i class="fas fa-save mr-2"></i>
                    Save Conversion
                </button>

            </div>
        </form>
    </div>
</div>
@endsection
