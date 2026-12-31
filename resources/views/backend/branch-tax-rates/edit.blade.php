@extends('layouts.Backend.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-slate-800">Edit Branch Tax Assignment</h1>
        <p class="mt-1 text-sm text-slate-500">
            Update tax settings for this branch.
        </p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6">

        {{-- Tax Rate Information --}}
        <div class="mb-6 rounded-lg bg-indigo-50 p-4">
            <p class="text-sm text-indigo-600">Tax Rate</p>
            <p class="mt-1 font-semibold text-indigo-900">
                {{ $taxRate->name }}
            </p>
            <p class="mt-1 text-sm text-indigo-700">
                {{ $taxRate->code }} ·
                {{ $taxRate->tax_type === 'percentage'
                    ? number_format((float) $taxRate->tax_rate, 2) . '%'
                    : number_format((float) $taxRate->tax_rate, 2) }}
            </p>
        </div>

        {{-- Branch Information --}}
        <div class="mb-6 rounded-lg border border-slate-200 p-4">
            <p class="text-sm text-slate-500">Assigned Branch</p>
            <p class="mt-1 font-semibold text-slate-800">
                {{ $assignment->branch?->name ?? 'Branch unavailable' }}
            </p>
            <p class="mt-1 text-sm text-slate-500">
                {{ $assignment->branch?->branch_code ?? '-' }}
            </p>
        </div>

        @if($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Update Form --}}
        <form method="POST"
              action="{{ route('admin.tax-rates.branches.update', [
                  'taxRate' => $taxRate->id,
                  'assignment' => $assignment->id,
              ]) }}"
              class="space-y-5">
            @csrf
            @method('PUT')

            <div class="space-y-4 rounded-lg border border-slate-200 p-4">
                <div class="flex items-start gap-3">
                    <input id="is_active"
                           name="is_active"
                           type="checkbox"
                           value="1"
                           @checked((bool) old('is_active', $assignment->is_active))
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">

                    <div>
                        <label for="is_active" class="font-medium text-slate-800">
                            Enable this tax rate
                        </label>
                        <p class="mt-1 text-sm text-slate-500">
                            Enable or disable this tax rate for the branch.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <input id="is_default"
                           name="is_default"
                           type="checkbox"
                           value="1"
                           @checked((bool) old('is_default', $assignment->is_default))
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">

                    <div>
                        <label for="is_default" class="font-medium text-slate-800">
                            Set as default tax rate
                        </label>
                        <p class="mt-1 text-sm text-slate-500">
                            Setting this as default replaces the previous default tax rate for this branch.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.tax-rates.branches.index', ['taxRate' => $taxRate->id]) }}"
                   class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>

                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    <i class="fas fa-save mr-2"></i>Update Assignment
                </button>
            </div>
        </form>

        {{-- Delete Assignment --}}
        @can('branch_tax_rates.delete', $assignment)
            <div class="mt-8 border-t border-red-100 pt-6">
                <h3 class="font-semibold text-red-700">Remove Assignment</h3>
                <p class="mt-1 text-sm text-slate-500">
                    This removes the tax rate assignment from this branch. It does not delete the tax rate itself.
                </p>

                <form method="POST"
                      action="{{ route('admin.tax-rates.branches.destroy', [
                          'taxRate' => $taxRate->id,
                          'assignment' => $assignment->id,
                      ]) }}"
                      onsubmit="return confirm('Are you sure you want to remove this branch tax assignment?')"
                      class="mt-4">
                    @csrf
                    @method('DELETE')

                    <button type="submit"
                            class="rounded-lg border border-red-300 px-5 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50">
                        <i class="fas fa-trash mr-2"></i>Remove Assignment
                    </button>
                </form>
            </div>
        @endcan
    </div>
</div>
@endsection