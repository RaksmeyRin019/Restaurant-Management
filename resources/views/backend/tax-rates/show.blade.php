@extends('layouts.Backend.app')

@section('title', 'Tax Rate Details')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Tax Rate Details</h1>
            <p class="mt-1 text-sm text-slate-500">
                View tax configuration and branch assignments.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.tax-rates.index') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <i class="fas fa-arrow-left mr-1"></i>
                Back
            </a>

            @can('update', $taxRate)
                <a href="{{ route('admin.tax-rates.edit', $taxRate->id) }}"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    <i class="fas fa-edit mr-1"></i>
                    Edit Tax Rate
                </a>
            @endcan

            @can('branch_tax_rates.view')
                <a href="{{ route('admin.tax-rates.branches.index', ['taxRate' => $taxRate->id]) }}"
                class="rounded-lg border border-indigo-200 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                    <i class="fas fa-code-branch mr-1"></i>
                    Branch Assignments
                </a>
            @endcan

            @can('branch_tax_rates.create')
                <a href="{{ route('admin.tax-rates.branches.create', ['taxRate' => $taxRate->id]) }}"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    <i class="fas fa-plus mr-1"></i>
                    Assign Branch
                </a>
            @endcan
        </div>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- Tax Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Tax Name</p>
            <h2 class="mt-2 text-xl font-bold text-slate-800">
                {{ $taxRate->name }}
            </h2>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Tax Code</p>
            <h2 class="mt-2 text-xl font-bold text-slate-800">
                {{ $taxRate->code }}
            </h2>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Tax Rate</p>
            <h2 class="mt-2 text-xl font-bold text-indigo-600">
                {{ number_format((float) $taxRate->tax_rate, 4) }}
                {{ $taxRate->tax_type === 'percentage' ? '%' : 'Fixed amount' }}
            </h2>
        </div>

    </div>

    {{-- Configuration --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="font-semibold text-slate-800">
                <i class="fas fa-calculator mr-2 text-indigo-500"></i>
                Tax Configuration
            </h2>
        </div>

        <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">

            <div>
                <p class="text-sm text-slate-500">Tax Type</p>
                <p class="mt-1 font-medium capitalize text-slate-800">
                    {{ str_replace('_', ' ', $taxRate->tax_type) }}
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">Calculation Method</p>
                <p class="mt-1 font-medium capitalize text-slate-800">
                    {{ $taxRate->tax_calculation }}
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">Status</p>
                <div class="mt-1">
                    @if($taxRate->is_active)
                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                            Active
                        </span>
                    @else
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                            Inactive
                        </span>
                    @endif
                </div>
            </div>

            <div>
                <p class="text-sm text-slate-500">Created By</p>
                <p class="mt-1 font-medium text-slate-800">
                    {{ $taxRate->creator?->name ?? 'System' }}
                </p>
            </div>

            <div class="md:col-span-2">
                <p class="text-sm text-slate-500">Description</p>
                <p class="mt-1 whitespace-pre-line text-slate-800">
                    {{ $taxRate->description ?: 'No description provided.' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">Created At</p>
                <p class="mt-1 text-sm text-slate-800">
                    {{ $taxRate->created_at?->format('d M Y, h:i A') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-slate-500">Last Updated</p>
                <p class="mt-1 text-sm text-slate-800">
                    {{ $taxRate->updated_at?->format('d M Y, h:i A') ?? '-' }}
                </p>
            </div>

        </div>
    </div>

    {{-- Branch Assignments --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-slate-800">
                    <i class="fas fa-code-branch mr-2 text-indigo-500"></i>
                    Branch Assignments
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Branches using this tax rate.
                </p>
            </div>

            <span class="text-sm text-slate-500">
                {{ $taxRate->branchTaxRates->count() }} assignment(s)
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">

                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-slate-500">
                            Branch
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-slate-500">
                            Status
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-slate-500">
                            Default
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    @forelse($taxRate->branchTaxRates as $assignment)
                        <tr class="hover:bg-slate-50">

                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-800">
                                    {{ $assignment->branch?->name ?? 'Unknown branch' }}
                                </p>

                                <p class="text-xs text-slate-500">
                                    {{ $assignment->branch?->branch_code ?? '-' }}
                                </p>
                            </td>

                            <td class="px-6 py-4">
                                @if($assignment->is_active)
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                @if($assignment->is_default)
                                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                                        Default
                                    </span>
                                @else
                                    <span class="text-sm text-slate-400">No</span>
                                @endif
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-10 text-center text-sm text-slate-500">
                                No branches have been assigned to this tax rate yet.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
