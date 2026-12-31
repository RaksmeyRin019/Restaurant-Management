@extends('layouts.backend.app')

@section('title', 'Restaurant Settings')

@section('content')
<div class="max-w-5xl mx-auto p-4 sm:p-6 space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-800">
            Restaurant Settings
        </h1>
        <p class="text-sm text-gray-500 mt-1">
            Manage your restaurant profile and general preferences.
        </p>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg bg-red-50 border border-red-200 p-4">
            <p class="font-semibold text-red-700 mb-2">
                Please correct the following errors:
            </p>

            <ul class="list-disc pl-5 text-sm text-red-600 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.settings.restaurant.update') }}"
          enctype="multipart/form-data"
          class="space-y-6">

        @csrf
        @method('PUT')

        {{-- Restaurant Information --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

            <div class="px-5 py-4 border-b border-gray-100">
                <h2 class="font-semibold text-gray-800">
                    Restaurant Information
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Basic information about your restaurant.
                </p>
            </div>

            <div class="p-5 space-y-5">

                {{-- Restaurant Logo --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">
                        Restaurant Logo
                    </label>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-5">

                        <div class="w-28 h-28 rounded-xl border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden">
                            @if($restaurant->logo)
                                <img
                                    src="{{ asset('storage/' . $restaurant->logo) }}"
                                    id="logoPreview"
                                    alt="Restaurant Logo"
                                    class="w-full h-full object-contain"
                                >
                            @else
                                <div id="logoPlaceholder" class="text-center text-gray-400">
                                    <svg xmlns="http://www.w3.org/2000/svg"
                                         class="w-10 h-10 mx-auto"
                                         fill="none"
                                         viewBox="0 0 24 24"
                                         stroke="currentColor">
                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              stroke-width="1.5"
                                              d="M3 7h18M5 7l1 13h12l1-13M9 7V4h6v3"/>
                                    </svg>
                                    <span class="text-xs">No Logo</span>
                                </div>

                                <img
                                    src=""
                                    id="logoPreview"
                                    alt="Logo Preview"
                                    class="hidden w-full h-full object-contain"
                                >
                            @endif
                        </div>

                        <div class="flex-1">
                            <input
                                type="file"
                                name="logo"
                                id="logoInput"
                                accept=".jpg,.jpeg,.png,.webp"
                                class="block w-full text-sm text-gray-600
                                       file:mr-4 file:py-2 file:px-4
                                       file:rounded-lg file:border-0
                                       file:bg-indigo-50 file:text-indigo-700
                                       hover:file:bg-indigo-100"
                            >

                            <p class="text-xs text-gray-500 mt-2">
                                JPG, JPEG, PNG or WEBP. Maximum size: 2 MB.
                            </p>

                            @error('logo')
                                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    {{-- Name --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Restaurant Name <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="text"
                            name="name"
                            value="{{ old('name', $restaurant->name) }}"
                            required
                            maxlength="255"
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Enter restaurant name"
                        >

                        @error('name')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Email Address
                        </label>

                        <input
                            type="email"
                            name="email"
                            value="{{ old('email', $restaurant->email) }}"
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="restaurant@example.com"
                        >

                        @error('email')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Phone --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Phone Number
                        </label>

                        <input
                            type="text"
                            name="phone"
                            value="{{ old('phone', $restaurant->phone) }}"
                            maxlength="30"
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Enter phone number"
                        >

                        @error('phone')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Address --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Address
                        </label>

                        <textarea
                            name="address"
                            rows="3"
                            class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Enter restaurant address"
                        >{{ old('address', $restaurant->address) }}</textarea>

                        @error('address')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </div>
        </div>

        {{-- General Preferences --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

            <div class="px-5 py-4 border-b border-gray-100">
                <h2 class="font-semibold text-gray-800">
                    General Preferences
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Configure your restaurant's currency and timezone.
                </p>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-5">

                {{-- Currency --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Default Currency <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="default_currency"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="USD"
                            @selected(old('default_currency', $restaurant->default_currency) === 'USD')>
                            USD - US Dollar
                        </option>

                        <option value="KHR"
                            @selected(old('default_currency', $restaurant->default_currency) === 'KHR')>
                            KHR - Cambodian Riel
                        </option>
                    </select>

                    @error('default_currency')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror

                    <p class="text-xs text-gray-500 mt-2">
                        This is the restaurant's default currency.
                    </p>
                </div>

                {{-- Timezone --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Timezone <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="timezone"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        @php
                            $selectedTimezone = old('timezone', $restaurant->timezone);
                            $timezones = [
                                'Asia/Phnom_Penh',
                                'Asia/Bangkok',
                                'Asia/Ho_Chi_Minh',
                                'Asia/Singapore',
                                'Asia/Kuala_Lumpur',
                                'Asia/Jakarta',
                                'Asia/Manila',
                                'Asia/Tokyo',
                                'Asia/Seoul',
                                'Asia/Kolkata',
                                'Asia/Dubai',
                                'Europe/London',
                                'Europe/Paris',
                                'America/New_York',
                                'America/Los_Angeles',
                                'UTC',
                            ];

                            if (!in_array($selectedTimezone, $timezones, true)) {
                                $timezones[] = $selectedTimezone;
                            }
                        @endphp

                        @foreach($timezones as $timezone)
                            <option value="{{ $timezone }}"
                                @selected($selectedTimezone === $timezone)>
                                {{ $timezone }}
                            </option>
                        @endforeach
                    </select>

                    @error('timezone')
                        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Restaurant Status --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h2 class="font-semibold text-gray-800">
                Restaurant Status
            </h2>

            <div class="mt-3 flex items-center gap-3">
                @if($restaurant->status === 'active')
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                        Active
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                        {{ ucfirst($restaurant->status) }}
                    </span>
                @endif

                <span class="text-xs text-gray-500">
                    Restaurant status is managed separately from profile settings.
                </span>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a
                href="{{ route('admin.settings.restaurant.index') }}"
                class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium text-center hover:bg-gray-50"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="px-6 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm"
            >
                Save Settings
            </button>
        </div>

    </form>
</div>

{{-- Logo Preview --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('logoInput');
        const preview = document.getElementById('logoPreview');
        const placeholder = document.getElementById('logoPlaceholder');

        if (!input || !preview) return;

        input.addEventListener('change', function (event) {
            const file = event.target.files[0];

            if (!file) return;

            if (!file.type.startsWith('image/')) {
                input.value = '';
                alert('Please select a valid image.');
                return;
            }

            const reader = new FileReader();

            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');

                if (placeholder) {
                    placeholder.classList.add('hidden');
                }
            };

            reader.readAsDataURL(file);
        });
    });
</script>
@endsection