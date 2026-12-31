@extends('layouts.Backend.app')

@section('title', 'Create Tax Rate')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Create Tax Rate</h1>
            <p class="mt-1 text-sm text-slate-500">
                Add a new tax definition for your restaurant.
            </p>
        </div>

        <a href="{{ route('admin.tax-rates.index') }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <i class="fas fa-arrow-left"></i>
            Back
        </a>
    </div>

    {{-- Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="font-semibold text-red-700">Please correct these errors:</p>
            <ul class="mt-2 list-inside list-disc text-sm text-red-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.tax-rates.store') }}"
          class="space-y-6">

        @csrf

        {{-- Basic Information --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="font-semibold text-slate-800">
                    <i class="fas fa-info-circle mr-2 text-indigo-500"></i>
                    Tax Information
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tax Name <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Example: VAT"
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
                        Tax Code <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        name="code"
                        value="{{ old('code') }}"
                        placeholder="Example: VAT10"
                        required
                        maxlength="50"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm uppercase focus:border-indigo-500 focus:ring-indigo-500"
                    >

                    <p class="mt-1 text-xs text-slate-400">
                        Letters, numbers, underscores and hyphens only.
                    </p>

                    @error('code')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Description
                    </label>

                    <textarea
                        name="description"
                        rows="3"
                        maxlength="255"
                        placeholder="Optional tax description..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >{{ old('description') }}</textarea>

                    @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Tax Configuration --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="font-semibold text-slate-800">
                    <i class="fas fa-calculator mr-2 text-indigo-500"></i>
                    Tax Configuration
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tax Type <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="tax_type"
                        id="tax_type"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="percentage" @selected(old('tax_type', 'percentage') === 'percentage')>
                            Percentage (%)
                        </option>

                        <option value="fixed" @selected(old('tax_type') === 'fixed')>
                            Fixed Amount
                        </option>
                    </select>

                    @error('tax_type')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tax Rate <span class="text-red-500">*</span>
                    </label>

                    <div class="relative">
                        <input
                            type="number"
                            name="tax_rate"
                            value="{{ old('tax_rate') }}"
                            required
                            min="0"
                            max="99999999999999.9999"
                            step="0.0001"
                            placeholder="10.0000"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 pr-12 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >

                        <span id="tax_rate_suffix"
                              class="absolute right-3 top-1/2 -translate-y-1/2 text-sm text-slate-400">
                            %
                        </span>
                    </div>

                    @error('tax_rate')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tax Calculation <span class="text-red-500">*</span>
                    </label>

                    <select
                        name="tax_calculation"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="exclusive" @selected(old('tax_calculation', 'exclusive') === 'exclusive')>
                            Exclusive — Add tax to the subtotal
                        </option>

                        <option value="inclusive" @selected(old('tax_calculation') === 'inclusive')>
                            Inclusive — Tax is already included in the price
                        </option>
                    </select>

                    @error('tax_calculation')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- Status --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

            <h2 class="font-semibold text-slate-800">
                <i class="fas fa-toggle-on mr-2 text-indigo-500"></i>
                Tax Status
            </h2>

            <label class="mt-4 flex cursor-pointer items-center gap-3">
                <input
                    type="hidden"
                    name="is_active"
                    value="0"
                >

                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked(old('is_active', '1') === '1' || old('is_active') === 1)
                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                >

                <span class="text-sm text-slate-700">
                    Activate this tax rate
                </span>
            </label>

        </div>

        {{-- Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">

            <a href="{{ route('admin.tax-rates.index') }}"
               class="rounded-lg border border-slate-300 px-5 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50">
                Cancel
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                <i class="fas fa-save"></i>
                Save Tax Rate
            </button>

        </div>

    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const taxType = document.getElementById('tax_type');
        const suffix = document.getElementById('tax_rate_suffix');

        function updateTaxSuffix() {
            suffix.textContent = taxType.value === 'percentage' ? '%' : 'Amount';
        }

        taxType.addEventListener('change', updateTaxSuffix);

        updateTaxSuffix();
    });
</script>
@endsection