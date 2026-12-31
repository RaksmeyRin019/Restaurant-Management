
@extends('layouts.Backend.app')

@section('title', 'Edit Branch Settings')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Branch Settings</h1>
            <p class="mt-1 text-sm text-slate-500">
                Configure information for {{ $branch->name }}.
            </p>
        </div>

        <a href="{{ route('admin.branch-settings.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <i class="fas fa-arrow-left"></i>
            Back to Branch Settings
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <div class="font-semibold text-red-700">Please correct the following errors:</div>
            <ul class="mt-2 list-inside list-disc text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form --}}
    <form method="POST"
          action="{{ route('admin.branch-settings.update', $branch->id) }}"
          class="space-y-6">

        @csrf
        @method('PUT')

        {{-- Basic Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="font-semibold text-slate-800">
                    <i class="fas fa-info-circle mr-2 text-indigo-500"></i>
                    Basic Information
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Branch Name <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $branch->name) }}"
                        required
                        maxlength="255"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Branch Code <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="branch_code"
                        value="{{ old('branch_code', $branch->branch_code) }}"
                        required
                        maxlength="30"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm uppercase focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    @error('branch_code')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Email
                    </label>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email', $branch->email) }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Phone
                    </label>
                    <input
                        type="text"
                        name="phone"
                        value="{{ old('phone', $branch->phone) }}"
                        maxlength="30"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    @error('phone')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Address --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="font-semibold text-slate-800">
                    <i class="fas fa-map-marker-alt mr-2 text-indigo-500"></i>
                    Address Information
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">

                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Address
                    </label>
                    <textarea
                        name="address"
                        rows="3"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >{{ old('address', $branch->address) }}</textarea>
                    @error('address')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        City
                    </label>
                    <input
                        type="text"
                        name="city"
                        value="{{ old('city', $branch->city) }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    @error('city')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Province
                    </label>
                    <input
                        type="text"
                        name="province"
                        value="{{ old('province', $branch->province) }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    @error('province')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Postal Code
                    </label>
                    <input
                        type="text"
                        name="postal_code"
                        value="{{ old('postal_code', $branch->postal_code) }}"
                        maxlength="20"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    @error('postal_code')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Regional Settings --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="font-semibold text-slate-800">
                    <i class="fas fa-globe mr-2 text-indigo-500"></i>
                    Regional Settings
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Timezone <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="timezone"
                        value="{{ old('timezone', $branch->timezone) }}"
                        required
                        maxlength="64"
                        placeholder="Asia/Phnom_Penh"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                    <p class="mt-1 text-xs text-slate-400">
                        Example: Asia/Phnom_Penh
                    </p>
                    @error('timezone')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Branch Status <span class="text-red-500">*</span>
                    </label>
                    <select
                        name="status"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="active" @selected(old('status', $branch->status) === 'active')>
                            Active
                        </option>
                        <option value="inactive" @selected(old('status', $branch->status) === 'inactive')>
                            Inactive
                        </option>
                    </select>
                    @error('status')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.branch-settings.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                <i class="fas fa-save"></i>
                Save Branch Settings
            </button>
        </div>

    </form>
</div>
@endsection
