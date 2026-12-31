
@extends('layouts.backend.app')

@section('title', 'Edit Unit Conversion')

@section('content')
<div class="p-6 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Edit Unit Conversion
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Update the conversion relationship between measurement units.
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

        <form action="{{ route('admin.unit-conversions.update', $conversion->id) }}"
              method="POST">
            @csrf
            @method('PUT')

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
                                {{ old('from_unit_id', $conversion->from_unit_id) == $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }} ({{ $unit->abbreviation }})
                                — {{ $unit->unit_type }}
                                @unless($unit->is_active)
                                    (Inactive)
                                @endunless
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
                        value="{{ old('conversion_factor', $conversion->conversion_factor) }}"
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
                                {{ old('to_unit_id', $conversion->to_unit_id) == $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }} ({{ $unit->abbreviation }})
                                — {{ $unit->unit_type }}
                                @unless($unit->is_active)
                                    (Inactive)
                                @endunless
                            </option>
                        @endforeach
                    </select>

                    @error('to_unit_id')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Existing Conversion --}}
                <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <p class="font-semibold text-blue-800">
                        Current Conversion
                    </p>

                    <p class="text-sm text-blue-700 mt-2">
                        1 {{ $conversion->fromUnit?->abbreviation ?? '-' }}
                        × {{ $conversion->conversion_factor }}
                        = {{ $conversion->conversion_factor }}
                        {{ $conversion->toUnit?->abbreviation ?? '-' }}
                    </p>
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
                    Update Conversion
                </button>

            </div>
        </form>
    </div>
</div>
@endsection

