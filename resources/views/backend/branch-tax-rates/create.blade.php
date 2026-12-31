@extends('layouts.Backend.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-slate-800">Assign Tax Rate to Branch</h1>
        <p class="mt-1 text-sm text-slate-500">
            Configure this tax rate for a restaurant branch.
        </p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6">
        <div class="mb-6 rounded-lg bg-indigo-50 p-4">
            <p class="text-sm text-indigo-600">Tax Rate</p>
            <p class="mt-1 font-semibold text-indigo-900">{{ $taxRate->name }}</p>
            <p class="mt-1 text-sm text-indigo-700">
                {{ $taxRate->code }} ·
                {{ $taxRate->tax_type === 'percentage'
                    ? number_format((float) $taxRate->tax_rate, 2) . '%'
                    : number_format((float) $taxRate->tax_rate, 2) }}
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

        <form method="POST"
              action="{{ route('admin.tax-rates.branches.store', ['taxRate' => $taxRate->id]) }}"
              class="space-y-5">
            @csrf

            <div>
                <label for="branch_id" class="mb-2 block text-sm font-semibold text-slate-700">
                    Select Branch <span class="text-red-500">*</span>
                </label>

                <select id="branch_id"
                        name="branch_id"
                        required
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Choose a branch</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected((string) old('branch_id') === (string) $branch->id)>
                            {{ $branch->name }} ({{ $branch->branch_code }})
                        </option>
                    @endforeach
                </select>

                @error('branch_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-4 rounded-lg border border-slate-200 p-4">
                <div class="flex items-start gap-3">
                    <input id="is_active"
                           name="is_active"
                           type="checkbox"
                           value="1"
                           @checked(old('is_active', '1') == '1')
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">

                    <div>
                        <label for="is_active" class="font-medium text-slate-800">
                            Enable this tax rate
                        </label>
                        <p class="mt-1 text-sm text-slate-500">
                            The branch can use this tax rate when it is active.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <input id="is_default"
                           name="is_default"
                           type="checkbox"
                           value="1"
                           @checked(old('is_default', '0') == '1')
                           class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">

                    <div>
                        <label for="is_default" class="font-medium text-slate-800">
                            Set as default tax rate
                        </label>
                        <p class="mt-1 text-sm text-slate-500">
                            Setting this as default will replace the previous default tax rate for this branch.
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
                    <i class="fas fa-link mr-2"></i>Assign Branch
                </button>
            </div>
        </form>
    </div>
</div>
@endsection