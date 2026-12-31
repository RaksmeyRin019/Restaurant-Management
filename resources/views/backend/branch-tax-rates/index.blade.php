 @extends('layouts.Backend.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Branch Tax Assignments</h1>
            <p class="mt-1 text-sm text-slate-500">
                Tax rate: {{ $taxRate->name }} ({{ $taxRate->code }})
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.tax-rates.show', $taxRate->id) }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Back to Tax Rate
            </a>

            @can('branch_tax_rates.create')
                <a href="{{ route('admin.tax-rates.branches.create', ['taxRate' => $taxRate->id]) }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    <i class="fas fa-plus mr-2"></i>Assign Branch
                </a>
            @endcan
        </div>
    </div>

    {{-- Tax Rate Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Tax Rate</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">
                {{ $taxRate->tax_type === 'percentage'
                    ? number_format((float) $taxRate->tax_rate, 2) . '%'
                    : number_format((float) $taxRate->tax_rate, 2) }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Tax Type</p>
            <p class="mt-2 text-lg font-semibold capitalize text-slate-800">
                {{ $taxRate->tax_type }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Calculation</p>
            <p class="mt-2 text-lg font-semibold capitalize text-slate-800">
                {{ $taxRate->tax_calculation }}
            </p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <form method="GET"
              action="{{ route('admin.tax-rates.branches.index', ['taxRate' => $taxRate->id]) }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-4">

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Search Branch</label>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Branch name or code"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                <select name="is_active"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All statuses</option>
                    <option value="1" @selected(request('is_active') === '1')>Active</option>
                    <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Default Assignment</label>
                <select name="is_default"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All assignments</option>
                    <option value="1" @selected(request('is_default') === '1')>Default</option>
                    <option value="0" @selected(request('is_default') === '0')>Not default</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>

                <a href="{{ route('admin.tax-rates.branches.index', ['taxRate' => $taxRate->id]) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Assignments Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-800">Assigned Branches</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Branch
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Assignment Status
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Default
                        </th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Created
                        </th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($assignments as $assignment)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4">
                                <p class="font-medium text-slate-800">
                                    {{ $assignment->branch?->name ?? 'Branch unavailable' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $assignment->branch?->branch_code ?? '-' }}
                                </p>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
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

                            <td class="whitespace-nowrap px-5 py-4">
                                @if($assignment->is_default)
                                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                                        Default
                                    </span>
                                @else
                                    <span class="text-sm text-slate-400">No</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                {{ $assignment->created_at?->format('d M Y') ?? '-' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                @can('branch_tax_rates.update', $assignment)
                                    <a href="{{ route('admin.tax-rates.branches.edit', [
                                        'taxRate' => $taxRate->id,
                                        'assignment' => $assignment->id,
                                    ]) }}"
                                       class="inline-flex items-center rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <i class="fas fa-code-branch text-3xl text-slate-300"></i>
                                <p class="mt-3 font-medium text-slate-600">No branch assignments found</p>
                                <p class="mt-1 text-sm text-slate-400">
                                    Assign this tax rate to a branch to get started.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($assignments->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $assignments->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection