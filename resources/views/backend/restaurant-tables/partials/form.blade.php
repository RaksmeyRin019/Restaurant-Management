@csrf

@php
    $isEdit = $isEdit ?? isset($table);
@endphp

@if($isEdit)
    @method('PUT')
@endif

<div class="space-y-6">

    {{-- Branch --}}
    <div>
        <label for="branch_id" class="block text-sm font-semibold text-slate-700">
            Branch <span class="text-rose-500">*</span>
        </label>

        <select
            name="{{ $isEdit ? '' : 'branch_id' }}"
            id="branch_id"
            required
            {{ $isEdit ? 'disabled' : '' }}
            class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-70"
        >
            <option value="">Select branch</option>

            @foreach($branches as $branch)
                <option
                    value="{{ $branch->id }}"
                    @selected((string) old('branch_id', $table->branch_id ?? '') === (string) $branch->id)
                >
                    {{ $branch->name }}
                </option>
            @endforeach
        </select>

        @if($isEdit)
            <input
                type="hidden"
                name="branch_id"
                value="{{ old('branch_id', $table->branch_id) }}"
            >

            <p class="mt-1 text-xs text-slate-400">
                The branch cannot be changed when editing an existing table.
            </p>
        @endif

        @error('branch_id')
            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Table Number --}}
    <div>
        <label for="table_number" class="block text-sm font-semibold text-slate-700">
            Table Number <span class="text-rose-500">*</span>
        </label>

        <input
            type="text"
            name="table_number"
            id="table_number"
            value="{{ old('table_number', $table->table_number ?? '') }}"
            maxlength="50"
            required
            class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
            placeholder="Example: T01"
        >

        @error('table_number')
            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Table Name --}}
    <div>
        <label for="name" class="block text-sm font-semibold text-slate-700">
            Table Name
        </label>

        <input
            type="text"
            name="name"
            id="name"
            value="{{ old('name', $table->name ?? '') }}"
            maxlength="255"
            class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
            placeholder="Example: Window Table"
        >

        @error('name')
            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Capacity, Floor and Zone --}}
    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">

        {{-- Capacity --}}
        <div>
            <label for="capacity" class="block text-sm font-semibold text-slate-700">
                Capacity <span class="text-rose-500">*</span>
            </label>

            <input
                type="number"
                name="capacity"
                id="capacity"
                value="{{ old('capacity', $table->capacity ?? 2) }}"
                min="1"
                max="65535"
                required
                class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
            >

            @error('capacity')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Floor --}}
        <div>
            <label for="floor" class="block text-sm font-semibold text-slate-700">
                Floor
            </label>

            <input
                type="text"
                name="floor"
                id="floor"
                value="{{ old('floor', $table->floor ?? '') }}"
                maxlength="100"
                class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
                placeholder="Ground Floor"
            >

            @error('floor')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Zone --}}
        <div>
            <label for="zone" class="block text-sm font-semibold text-slate-700">
                Zone
            </label>

            <input
                type="text"
                name="zone"
                id="zone"
                value="{{ old('zone', $table->zone ?? '') }}"
                maxlength="100"
                class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
                placeholder="Indoor / Outdoor"
            >

            @error('zone')
                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

    </div>

    {{-- Table Status --}}
    <div>
        <label for="status" class="block text-sm font-semibold text-slate-700">
            Table Status
        </label>

        <select
            name="status"
            id="status"
            class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
        >
            @foreach(['available', 'occupied', 'reserved', 'maintenance'] as $status)
                <option
                    value="{{ $status }}"
                    @selected(old('status', $table->status ?? 'available') === $status)
                >
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>

        @error('status')
            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Active Status --}}
    <div>
        <label for="is_active" class="block text-sm font-semibold text-slate-700">
            Active Status
        </label>

        <select
            name="is_active"
            id="is_active"
            class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
        >
            <option
                value="1"
                @selected((string) old('is_active', $table->is_active ?? 1) === '1')
            >
                Active
            </option>

            <option
                value="0"
                @selected((string) old('is_active', $table->is_active ?? 1) === '0')
            >
                Inactive
            </option>
        </select>

        @error('is_active')
            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Notes --}}
    <div>
        <label for="notes" class="block text-sm font-semibold text-slate-700">
            Notes
        </label>

        <textarea
            name="notes"
            id="notes"
            rows="4"
            class="mt-2 block w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm shadow-sm focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
            placeholder="Additional information..."
        >{{ old('notes', $table->notes ?? '') }}</textarea>

        @error('notes')
            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    {{-- Form Actions --}}
    <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-6 sm:flex-row">

        <a
            href="{{ route('admin.restaurant-tables.index') }}"
            class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
        >
            Cancel
        </a>

        <button
            type="submit"
            class="inline-flex items-center justify-center rounded-xl bg-emerald-500 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-600"
        >
            {{ $isEdit ? 'Update Table' : 'Create Table' }}
        </button>

    </div>

</div>
