
@extends('layouts.Backend.app')

@section('title', 'Tax Rates')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Tax Rates</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage restaurant taxes and calculation settings.
            </p>
        </div>

        @can('tax_rates.create')
            <a href="{{ route('admin.tax-rates.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                <i class="fas fa-plus"></i>
                Add Tax Rate
            </a>
        @endcan
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('admin.tax-rates.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-4">

            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                    Search
                </label>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Tax name or code..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                    Tax Type
                </label>
                <select name="tax_type"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Types</option>
                    <option value="percentage" @selected(request('tax_type') === 'percentage')>Percentage</option>
                    <option value="fixed" @selected(request('tax_type') === 'fixed')>Fixed Amount</option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                    Status
                </label>
                <select name="is_active"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Statuses</option>
                    <option value="1" @selected(request('is_active') === '1')>Active</option>
                    <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                    <i class="fas fa-search"></i>
                    Filter
                </button>

                <a href="{{ route('admin.tax-rates.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tax Rates Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-800">Tax Rate List</h2>
            <span class="text-sm text-slate-500">
                {{ $taxRates->total() }} total records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Tax Name</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Code</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Type</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Rate</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Calculation</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($taxRates as $taxRate)
                        <tr class="hover:bg-slate-50">

                            <td class="px-5 py-4">
                                <div class="font-medium text-slate-800">
                                    {{ $taxRate->name }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $taxRate->description ?: 'No description' }}
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm font-medium text-slate-600">
                                {{ $taxRate->code }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ ucfirst($taxRate->tax_type) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-800">
                                {{ number_format((float) $taxRate->tax_rate, 4) }}
                                {{ $taxRate->tax_type === 'percentage' ? '%' : '' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                {{ ucfirst($taxRate->tax_calculation) }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if($taxRate->is_active)
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="flex justify-end gap-2">

                                    @can('view', $taxRate)
                                        <a href="{{ route('admin.tax-rates.show', $taxRate->id) }}"
                                           class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 hover:bg-slate-100"
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endcan

                                    @can('update', $taxRate)
                                        <a href="{{ route('admin.tax-rates.edit', $taxRate->id) }}"
                                           class="rounded-lg border border-indigo-200 px-3 py-2 text-sm text-indigo-600 hover:bg-indigo-50"
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan

                                    @can('delete', $taxRate)
                                        <form method="POST"
                                              action="{{ route('admin.tax-rates.destroy', $taxRate->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this tax rate?');">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-600 hover:bg-red-50"
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <i class="fas fa-percent text-3xl text-slate-300"></i>
                                <p class="mt-3 font-medium text-slate-600">No tax rates found</p>
                                <p class="mt-1 text-sm text-slate-400">
                                    Create your first tax rate to get started.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($taxRates->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $taxRates->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
