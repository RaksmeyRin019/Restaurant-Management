@php
    $isEdit = $isEdit ?? isset($branch);
@endphp

@csrf

@if($isEdit)
    @method('PUT')
@endif

{{-- Restaurant --}}
@if(auth()->user()->hasRole('super_admin'))
    <div>
        <label for="restaurant_id" class="mb-2 block text-sm font-medium text-gray-700">
            Restaurant <span class="text-red-500">*</span>
        </label>

        <select
            id="restaurant_id"
            name="restaurant_id"
            required
            @disabled($isEdit)
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100"
        >
            <option value="">Select Restaurant</option>

            @foreach($restaurants as $restaurant)
                <option
                    value="{{ $restaurant->id }}"
                    @selected((string) old('restaurant_id', $branch->restaurant_id ?? '') === (string) $restaurant->id)
                >
                    {{ $restaurant->name }}
                </option>
            @endforeach
        </select>

        @if($isEdit)
            <input type="hidden" name="restaurant_id" value="{{ $branch->restaurant_id }}">
            <p class="mt-1 text-xs text-gray-500">
                A branch cannot be moved to another restaurant.
            </p>
        @endif

        @error('restaurant_id')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
@else
    <input
        type="hidden"
        name="restaurant_id"
        value="{{ auth()->user()->restaurant_id }}"
    >
@endif

{{-- Basic Information --}}
<div class="grid grid-cols-1 gap-5 md:grid-cols-2">

    <div>
        <label for="name" class="mb-2 block text-sm font-medium text-gray-700">
            Branch Name <span class="text-red-500">*</span>
        </label>

        <input
            type="text"
            id="name"
            name="name"
            value="{{ old('name', $branch->name ?? '') }}"
            required
            maxlength="255"
            placeholder="Branch name"
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="branch_code" class="mb-2 block text-sm font-medium text-gray-700">
            Branch Code <span class="text-red-500">*</span>
        </label>

        <input
            type="text"
            id="branch_code"
            name="branch_code"
            value="{{ old('branch_code', $branch->branch_code ?? '') }}"
            required
            maxlength="30"
            placeholder="e.g. PP001"
            class="w-full rounded-lg border-gray-300 text-sm uppercase shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        @error('branch_code')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="mb-2 block text-sm font-medium text-gray-700">
            Email
        </label>

        <input
            type="email"
            id="email"
            name="email"
            value="{{ old('email', $branch->email ?? '') }}"
            maxlength="255"
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        @error('email')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="mb-2 block text-sm font-medium text-gray-700">
            Phone
        </label>

        <input
            type="text"
            id="phone"
            name="phone"
            value="{{ old('phone', $branch->phone ?? '') }}"
            maxlength="30"
            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
        >

        @error('phone')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

</div>

{{-- Address --}}
<div class="border-t border-gray-200 pt-5">
    <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-700">
        Address Information
    </h3>

    <div class="space-y-5">

        <div>
            <label for="address" class="mb-2 block text-sm font-medium text-gray-700">
                Address
            </label>

            <textarea
                id="address"
                name="address"
                rows="3"
                maxlength="255"
                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >{{ old('address', $branch->address ?? '') }}</textarea>

            @error('address')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-3">

            <div>
                <label for="city" class="mb-2 block text-sm font-medium text-gray-700">
                    City
                </label>

                <input
                    type="text"
                    id="city"
                    name="city"
                    value="{{ old('city', $branch->city ?? '') }}"
                    maxlength="255"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >

                @error('city')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="province" class="mb-2 block text-sm font-medium text-gray-700">
                    Province
                </label>

                <input
                    type="text"
                    id="province"
                    name="province"
                    value="{{ old('province', $branch->province ?? '') }}"
                    maxlength="255"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >

                @error('province')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="postal_code" class="mb-2 block text-sm font-medium text-gray-700">
                    Postal Code
                </label>

                <input
                    type="text"
                    id="postal_code"
                    name="postal_code"
                    value="{{ old('postal_code', $branch->postal_code ?? '') }}"
                    maxlength="20"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >

                @error('postal_code')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>
</div>

{{-- Settings --}}
<div class="border-t border-gray-200 pt-5">
    <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-700">
        Branch Settings
    </h3>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

        <div>
            <label for="timezone" class="mb-2 block text-sm font-medium text-gray-700">
                Timezone <span class="text-red-500">*</span>
            </label>

            <select
                id="timezone"
                name="timezone"
                required
                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                @foreach([
                    'Asia/Phnom_Penh' => 'Cambodia (Phnom Penh)',
                    'Asia/Bangkok' => 'Thailand (Bangkok)',
                    'Asia/Singapore' => 'Singapore',
                    'Asia/Kuala_Lumpur' => 'Malaysia (Kuala Lumpur)',
                    'Asia/Ho_Chi_Minh' => 'Vietnam (Ho Chi Minh)',
                ] as $timezone => $label)
                    <option
                        value="{{ $timezone }}"
                        @selected(old('timezone', $branch->timezone ?? 'Asia/Phnom_Penh') === $timezone)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            @error('timezone')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="status" class="mb-2 block text-sm font-medium text-gray-700">
                Status <span class="text-red-500">*</span>
            </label>

            <select
                id="status"
                name="status"
                required
                class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="active" @selected(old('status', $branch->status ?? 'active') === 'active')>
                    Active
                </option>

                <option value="inactive" @selected(old('status', $branch->status ?? '') === 'inactive')>
                    Inactive
                </option>
            </select>

            @error('status')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

    </div>
</div>

{{-- Actions --}}
<div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:justify-end">

    <a
        href="{{ $isEdit ? route('admin.branches.show', $branch) : route('admin.branches.index') }}"
        class="inline-flex justify-center rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
    >
        Cancel
    </a>

    <button
        type="submit"
        class="inline-flex justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700"
    >
        {{ $isEdit ? 'Update Branch' : 'Create Branch' }}
    </button>

</div>